<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Reimbursement;
use Illuminate\Auth\Access\Response;

class ReimbursementPolicy
{
    public function uploadReceipt(User $user, Reimbursement $reimbursement): Response
    {
        return $user->id === $reimbursement->user_id ? Response::allow() : Response::denyAsNotFound();
    }
}
