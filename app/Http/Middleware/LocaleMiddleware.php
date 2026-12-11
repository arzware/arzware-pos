<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use App\Http\Controllers\LanguageController;

class LocaleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /**
         * Language Settings
        */
        $cookie = $request->cookie('language_data');
        $data = $cookie ? json_decode($cookie, true) : null;
        $code = is_array($data) ? ($data['language_code'] ?? null) : null;

        // Use the saved language only while it is still installed (lang/<code>);
        // a removed language (Hindi) or a damaged cookie falls back to the default.
        if (is_string($code) && preg_match('/^[A-Za-z_-]{2,10}$/', $code) && is_dir(lang_path($code))) {
          App::setLocale($code);
        }else{
            //Load Default
            $language = new LanguageController();
            $defaultLanguage = $language->setDefaultLanguage();

            // Views read the request cookie (direction, flag); give them the
            // default for this request too, not the stale value.
            $request->cookies->set('language_data', json_encode($defaultLanguage));
        }

        /**
         * Theme Settings
         * */
        if($cookie = $request->cookie('theme_mode')) {
          // Get json data
          $data = $cookie;
          
        }else{
            //Load Default
            $language = new LanguageController();
            $language->switchTheme();
        }

        return $next($request);
    }
}
