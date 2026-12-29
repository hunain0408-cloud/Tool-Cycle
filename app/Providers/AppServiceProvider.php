<?php

namespace App\Providers;

use App\Models\User;
use App\Notifications\SiteNotification;
use App\Support\OtpCode;
use App\Support\WhatsNew;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Text typed by users, such as a ticket subject, cannot add links to our emails.
        Markdown::withSecuredEncoding();

        // Tests fail when a page loads related records one by one (the N+1 problem).
        Model::preventLazyLoading($this->app->runningUnitTests());

        // Requests allowed per minute, counted separately for each user, or for each IP address of a guest.
        $limits = ['register' => 10, 'password-email' => 5, 'code' => 6, 'password' => 10, 'checkout' => 6, 'chat' => 30, 'listing' => 15, 'contact' => 5, 'assistant' => 20];
        foreach ($limits as $name => $perMinute) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($perMinute)->by($request->user()?->id ?: $request->ip()));
        }

        Password::defaults(fn () => Password::min(8)->max(16)->mixedCase()->numbers()->symbols());

        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            $code = OtpCode::issue('verify', (string) $notifiable->getKey());

            return (new MailMessage)
                ->subject('Verify your ToolCycle email')
                ->line('Use this 6-digit verification code on ToolCycle:')
                ->line("**{$code}**")
                ->line('Or click the button below to verify directly:')
                ->action('Verify Email Address', $url)
                ->line('This code and link expire in 30 minutes.');
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $email = $notifiable->getEmailForPasswordReset();
            $code = OtpCode::issue('reset', $email);
            Cache::put("otp:reset_token:{$email}", $token, now()->addMinutes(30));
            $url = url(route('password.reset', ['token' => $token, 'email' => $email], false));

            return (new MailMessage)
                ->subject('Reset your ToolCycle password')
                ->line('Use this 6-digit password reset code on ToolCycle:')
                ->line("**{$code}**")
                ->line('Or click the button below to choose a new password:')
                ->action('Reset Password', $url)
                ->line('This code expires in 30 minutes.');
        });

        // Share saved product IDs per HTTP request so heart badges stay accurate with one query.
        View::composer(['layouts.app', 'components.product-grid', 'product'], function ($view) {
            $request = request();
            if (! $request->attributes->has('saved_product_ids')) {
                $user = auth()->user();
                $request->attributes->set('saved_product_ids', $user ? $user->savedProducts()->pluck('products.id')->all() : []);
            }
            $view->with('savedIds', $request->attributes->get('saved_product_ids'));
        });

        // Share "New since your last visit" popup items once per storefront request.
        View::composer('layouts.app', function ($view) {
            $request = request();
            if (! $request->attributes->has('whats_new_loaded')) {
                $request->attributes->set('whats_new_loaded', true);
                $request->attributes->set('whats_new_data', WhatsNew::forRequest($request));
            }
            $view->with('whatsNew', $request->attributes->get('whats_new_data'));
        });

        // Share unread notifications popup once per admin panel page load.
        View::composer('layouts.admin', function ($view) {
            $request = request();
            if (! $request->attributes->has('admin_unread_popup_loaded')) {
                $request->attributes->set('admin_unread_popup_loaded', true);
                $popup = null;
                $user = auth()->user();
                if (
                    $user
                    && $user->isAdmin()
                    && $request->isMethod('GET')
                    && ! $request->expectsJson()
                    && ! $request->routeIs('notifications', 'notifications.*')
                ) {
                    $unreadIds = $user->unreadNotifications()->pluck('id')->all();
                    $dismissedIds = (array) $request->session()->get('admin_notif_popup_dismissed_ids', []);
                    if (count(array_diff($unreadIds, $dismissedIds)) > 0) {
                        $popup = [
                            'total' => count($unreadIds),
                            'items' => $user->unreadNotifications()->latest()->take(8)->get(),
                        ];
                    }
                }
                $request->attributes->set('admin_unread_popup_data', $popup);
            }
            $view->with('adminUnreadPopup', $request->attributes->get('admin_unread_popup_data'));
        });

        // The admin hears about a new seller only after the seller has proved their email is real.
        Event::listen(function (Verified $event) {
            if ($event->user->isSeller() && $event->user->sellerProfile?->status === 'pending') {
                Notification::send(User::where('role', 'admin')->get(), new SiteNotification(
                    'New seller request',
                    "{$event->user->name} wants to sell on ToolCycle.",
                    route('admin.sellers.show', $event->user),
                ));
            }
        });
    }
}
