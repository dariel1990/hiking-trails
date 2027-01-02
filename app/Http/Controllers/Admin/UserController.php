<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\StreamsCsv;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\UserReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    use StreamsCsv;

    public function index(Request $request, UserReportService $report): View
    {
        $filters = $report->filters($request);

        return view('admin.users.index', [
            'filters' => $filters,
            'stats' => $report->stats($filters),
            'privateEmailCount' => User::query()->applePrivateEmail()->count(),
            'users' => $report->query($filters)->paginate(setting('admin_per_page'))->withQueryString(),
        ]);
    }

    public function export(Request $request, UserReportService $report): StreamedResponse
    {
        $timezone = config('app.local_timezone');

        return $this->streamCsv(
            'users',
            ['ID', 'Name', 'Email', 'Phone', 'Role', 'Status', 'Email verified', 'Signs in with', 'Plan', 'Platform', 'Plan expires', 'Joined', 'Last active'],
            $report->query($report->filters($request))->lazy(200)->map(function (User $user) use ($timezone): array {
                $subscription = $user->reportSubscription();

                return [
                    $user->id,
                    $user->name,
                    $user->email,
                    $user->phone,
                    $user->is_admin ? 'Admin' : 'Member',
                    $user->is_active ? 'Active' : 'Suspended',
                    $user->email_verified_at ? 'Yes' : 'No',
                    $user->signUpMethodLabel(),
                    $user->planLabel(),
                    $subscription?->platformLabel(),
                    $subscription?->expires_at?->timezone($timezone)->format('Y-m-d'),
                    $user->created_at->timezone($timezone)->format('Y-m-d'),
                    $user->last_active_at?->timezone($timezone)->format('Y-m-d H:i'),
                ];
            }),
        );
    }

    public function show(int $user, UserReportService $report): View
    {
        $user = $report->withLastActive()->findOrFail($user);

        return view('admin.users.show', [
            'user' => $user,
            'subscriptions' => $user->subscriptions()->latest()->get(),
            'devices' => $user->tokens()->latest('last_used_at')->get(),
            'activity' => $user->activityLogs()->with('actor')->latest('id')->limit(20)->get(),
            'emails' => $user->emailLogs()->latest('id')->limit(10)->get(),
            'visits' => $user->trailVisits()->with('trail')->latest('id')->limit(10)->get(),
            'acceptances' => $user->legalAcceptances()->with('version')->latest('accepted_at')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        User::create([
            'name' => $request->name,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'bio' => $request->bio,
            'password' => $request->password,
            'is_admin' => $request->boolean('is_admin'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = [
            'name' => $request->name,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'bio' => $request->bio,
            'is_admin' => $request->boolean('is_admin'),
            'is_active' => $request->boolean('is_active'),
        ];

        if (filled($request->password)) {
            $data['password'] = $request->password;
        }

        $user->update($data);

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted.');
    }
}
