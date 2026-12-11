<?php

/*
| Every route (method, URI, name, action, resolved middleware) must match the
| recorded snapshot. During the Laravel upgrade any difference has to be
| explained in docs/UPGRADE.md, then re-recorded deliberately:
|   UPDATE_GOLDEN=1 php artisan test --filter=RouteSnapshot
*/

use Illuminate\Support\Facades\Route;

function currentRoutes(): array
{
    $router = app('router');
    $routes = collect(Route::getRoutes()->getRoutes())->map(fn ($route) => [
        'method' => implode('|', $route->methods()),
        'uri' => $route->uri(),
        'name' => $route->getName(),
        'action' => ltrim($route->getActionName(), '\\'),
        'middleware' => collect($router->gatherRouteMiddleware($route))
            ->map(fn ($m) => $m instanceof Closure ? 'Closure' : $m)->values()->all(),
    ]);

    return $routes->sortBy(fn ($r) => $r['uri'].' '.$r['method'])->values()->all();
}

it('keeps every route, its name, action and middleware unchanged', function () {
    $file = __DIR__.'/golden/routes.json';
    $current = currentRoutes();

    if (getenv('UPDATE_GOLDEN') === '1') {
        file_put_contents($file, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
        $this->markTestIncomplete('Golden file recorded: tests/Arzware/golden/routes.json');
    }

    $key = fn ($r) => $r['method'].' '.$r['uri'];
    $before = collect(json_decode(file_get_contents($file), true))->keyBy($key);
    $now = collect($current)->keyBy($key);

    $diff = [];
    foreach ($before->keys()->diff($now->keys()) as $k) {
        $diff[] = "removed  {$k}";
    }
    foreach ($now->keys()->diff($before->keys()) as $k) {
        $diff[] = "added    {$k}";
    }
    foreach ($now->keys()->intersect($before->keys()) as $k) {
        foreach (['name', 'action', 'middleware'] as $field) {
            if ($now[$k][$field] !== $before[$k][$field]) {
                $diff[] = "changed  {$k} {$field}: ".json_encode($before[$k][$field]).' -> '.json_encode($now[$k][$field]);
            }
        }
    }

    expect($diff)->toBe([], "Routes differ from tests/Arzware/golden/routes.json:\n".implode("\n", $diff));
});
