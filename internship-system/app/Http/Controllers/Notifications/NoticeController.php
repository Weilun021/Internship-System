<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http\Controllers\Notifications;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Notifications\StoreAnnouncementRequest;
use App\Models\Announcement;
use App\Models\UserAlert;
use App\Services\Notifications\SupervisorNotificationService;
use App\Services\Notifications\UserAlertService;
use App\Validation\Rule;
use Carbon\CarbonImmutable;

class NoticeController extends Controller
{
    public function status(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'unreadNotifications' => app(\App\Services\Notifications\UserAlertService::class)->unreadCount($user),
            'unreadMessages' => in_array($user->role, [UserRole::Student, UserRole::Company], true)
                ? app(\App\Services\Internship\ApplicationMessagingService::class)->unreadCount($user) : 0,
        ], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $announcements = Announcement::where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        if ($user->role !== UserRole::Admin) {
            $audiences = ['all', $user->role->value];
            if (in_array($user->role, [UserRole::Student, UserRole::Supervisor], true)) {
                $audiences[] = Announcement::ACADEMIC_AUDIENCE;
            }

            $announcements->whereIn('audience', $audiences)
                ->where(fn ($q) => $q->whereNull('faculty')->orWhere('faculty', $user->faculty?->value))
                ->where(fn ($q) => $q->whereNull('branch')->orWhere('branch', $user->branch?->value));
        }

        $filters = $request->validate(['tab' => ['nullable', Rule::in(['unread', 'read'])]]);
        $notificationTab = $filters['tab'] ?? 'unread';
        if ($user->role === UserRole::Supervisor) {
            $filters += $request->validate(['q' => ['nullable', 'string', 'max:200']]);
        }
        $supervisorData = $user->role === UserRole::Supervisor
            ? app(SupervisorNotificationService::class)->page($user, $filters) : [];

        $alerts = $supervisorData['alerts'] ?? app(UserAlertService::class)->inbox($user, $notificationTab)
            ->latest()->paginate(20, ['*'], 'alert_page')->withQueryString();
        return view('notifications.index', $supervisorData + ['announcements' => $announcements->latest()->paginate(10, ['*'], 'notice_page'),
            'unreadNotificationCount' => app(\App\Services\Notifications\UserAlertService::class)->unreadCount($user),
            'notificationTab' => $notificationTab,
            'notificationContexts' => $supervisorData['notificationContexts'] ?? app(\App\Services\Notifications\NotificationContextService::class)->contexts($user, $alerts),
            'alerts' => $alerts]);
    }

    public function store(StoreAnnouncementRequest $request)
    {
        $data = $request->validated();
        if ($data['expires_at'] ?? null) {
            $data['expires_at'] = CarbonImmutable::parse($data['expires_at'], 'Asia/Kuala_Lumpur')->utc();
        }
        Announcement::create($data + ['created_by' => $request->user()->id]);

        return back()->with('status', 'Announcement published.');
    }

    public function read(Request $request, UserAlert $alert)
    {
        abort_unless($alert->user_id === $request->user()->id, 403);
        abort_unless(UserAlert::available()->whereKey($alert->id)->exists(), 404);
        app(UserAlertService::class)->markRead($request->user(), $alert);

        [$route, $parameters] = app(\App\Services\Notifications\UserAlertService::class)->destination($alert, $request->user());

        return redirect()->route($route, $parameters);
    }

    public function readAll(Request $request)
    {
        app(\App\Services\Notifications\UserAlertService::class)->markAllRead($request->user());

        return redirect()->route('notices.index')->with('status', 'All notifications marked as read.');
    }
}
