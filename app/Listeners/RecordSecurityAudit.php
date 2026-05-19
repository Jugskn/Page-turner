<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;

class RecordSecurityAudit
{
    public function __construct(
        protected AuditLogger $auditLogger,
    ) {}

    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->auditLogger->record('login', $event->user, [], [
                'email' => $event->user->email,
            ], 'security');
        }
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            $this->auditLogger->record('logout', $event->user, [], [], 'security');
        }
    }

    public function handleFailed(Failed $event): void
    {
        $this->auditLogger->record('login_failed', null, [], [
            'email' => $event->credentials['email'] ?? null,
        ], 'security');
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        if ($event->user instanceof User) {
            $this->auditLogger->record('password_reset', $event->user, [], [], 'security');
        }
    }
}
