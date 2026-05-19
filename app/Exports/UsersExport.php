<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class UsersExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(protected bool $redactPii = false) {}

    public function query(): Builder
    {
        return User::query()->orderBy('id');
    }

    public function headings(): array
    {
        return ['ID', 'Name', 'Email', 'Role', 'Email Verified', '2FA Enabled', 'Created At'];
    }

    public function map($user): array
    {
        return [
            $user->id,
            $user->name,
            $this->redactPii ? $this->maskEmail($user->email) : $user->email,
            $user->role,
            $user->email_verified_at ? 'Yes' : 'No',
            $user->two_factor_enabled ? 'Yes' : 'No',
            $user->created_at?->format('Y-m-d H:i'),
        ];
    }

    protected function maskEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2);

        return substr($local, 0, 1).'***@'.$domain;
    }
}
