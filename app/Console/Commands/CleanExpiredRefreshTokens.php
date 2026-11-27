<?php

namespace App\Console\Commands;

use App\Models\RefreshToken;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:clean-expired-refresh-tokens')]
#[Description('Delete expired refresh tokens from database')]
class CleanExpiredRefreshTokens extends Command
{
    public function handle(): int
    {
        $deleted = RefreshToken::where('expires_at', '<', now())->delete();

        $this->info("Deleted {$deleted} expired refresh tokens.");

        return self::SUCCESS;
    }
}