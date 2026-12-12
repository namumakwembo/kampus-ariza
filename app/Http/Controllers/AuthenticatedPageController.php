<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

abstract class AuthenticatedPageController extends Controller
{
    final public function page(Request $request): View
    {
        return view($this->viewName(), $this->viewData($request->user()));
    }

    abstract protected function viewName(): string;

    /** @return array<string, mixed> */
    protected function viewData(User $user): array
    {
        return ['user' => $user];
    }
}
