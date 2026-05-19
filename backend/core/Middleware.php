<?php
class Middleware {
    public static function requireAuth(): array {
        $token = Request::bearerToken();
        $user  = Auth::decode($token);
        if (!$user) {
            Response::error('Unauthorized', 401);
        }
        return $user;
    }

    public static function requireSuperAdmin(array $user): void {
        if ($user['role'] !== 'super_admin') {
            Response::error('Forbidden — Super Admin only', 403);
        }
    }

    public static function requireFranchiseOrAbove(array $user): void {
        if (!in_array($user['role'], ['super_admin', 'franchise_admin', 'staff'])) {
            Response::error('Forbidden', 403);
        }
    }

    /**
     * Returns the effective franchise_id to use in a query.
     * Super admin may pass ?franchise_id=X; franchise admins are locked to their own.
     */
    public static function scopedFranchiseId(array $user): int {
        if ($user['role'] === 'super_admin') {
            $qid = (int) Request::query('franchise_id', 0);
            return $qid;
        }
        return (int) $user['franchise_id'];
    }

    /**
     * Verifies that a specific record's franchise_id matches the user's scope.
     */
    public static function assertOwnership(array $user, int $recordFranchiseId): void {
        if ($user['role'] !== 'super_admin' && (int) $user['franchise_id'] !== $recordFranchiseId) {
            Response::error('Forbidden — not your franchise', 403);
        }
    }
}
