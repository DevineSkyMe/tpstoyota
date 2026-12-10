<?php

namespace App\Providers;

use App\Models\Message;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Share authenticated user cheaply (already in memory, zero DB queries).
        View::composer('*', function ($view) {
            $view->with('currentUser', auth()->user());
        });

        // Compute unread message count at most ONCE per HTTP request, only for views that display it.
        View::composer(['partials.navbar', 'partials.sidebar'], function ($view) {
            $user = auth()->user();

            if (! $user) {
                $view->with('unreadMessagesCount', 0);

                return;
            }

            $request = request();
            $cacheKey = '_unread_messages_count_'.$user->id;

            if (! $request->attributes->has($cacheKey)) {
                $count = Message::where('receiver_id', $user->id)
                    ->where('is_read', false)
                    ->count();
                $request->attributes->set($cacheKey, $count);
            }

            $view->with('unreadMessagesCount', (int) $request->attributes->get($cacheKey, 0));
        });
    }
}
