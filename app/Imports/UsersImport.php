<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UsersImport implements ToCollection, WithHeadingRow, WithChunkReading, SkipsOnFailure
{
    use SkipsFailures;

    public int $successCount = 0;

    /** @var array<string, string> */
    protected array $passwordHashes = [];

    public function collection(Collection $rows): void
    {
        set_time_limit(0);

        foreach ($rows as $row) {
            $data = [
                'name' => trim((string) ($row['name'] ?? '')),
                'email' => trim((string) ($row['email'] ?? '')),
                'password' => (string) ($row['password'] ?? 'password'),
                'role' => strtolower(trim((string) ($row['role'] ?? 'customer'))),
            ];

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
                'password' => ['required', 'string', 'min:8'],
                'role' => ['required', Rule::in(['admin', 'customer'])],
            ]);

            if ($validator->fails()) {
                continue;
            }

            $validated = $validator->validated();

            User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $this->hashedPassword($validated['password']),
                'role' => $validated['role'],
            ]);

            $this->successCount++;
        }
    }

    public function chunkSize(): int
    {
        return (int) config('pageturner.import.users_chunk_size', 50);
    }

    protected function hashedPassword(string $plain): string
    {
        return $this->passwordHashes[$plain] ??= Hash::make($plain);
    }
}
