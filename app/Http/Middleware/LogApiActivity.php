<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\ActivityLog;

class LogApiActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only log API requests (not web routes)
        if ($request->is('api/*')) {
            $user = $request->user();
            $method = $request->method();
            $path = $request->path();
            
            // Determine action based on HTTP method
            $action = match($method) {
                'GET' => 'view',
                'POST' => 'create',
                'PUT', 'PATCH' => 'update',
                'DELETE' => 'delete',
                default => 'access'
            };

            // Extract model from route
            $route = $request->route();
            $modelType = null;
            $modelId = null;
            
            if ($route) {
                $routeName = $route->getName();
                $parameters = $route->parameters();
                
                // Try to extract model type and ID from route
                foreach (['order', 'product', 'customer', 'warehouse', 'notification'] as $model) {
                    if (isset($parameters[$model]) || isset($parameters['id'])) {
                        $modelType = 'App\\Models\\' . ucfirst($model === 'id' ? $this->guessModelFromPath($path) : $model);
                        $modelId = $parameters[$model] ?? $parameters['id'] ?? null;
                        break;
                    }
                }
            }

            ActivityLog::create([
                'user_id' => $user?->id,
                'action' => $action,
                'model_type' => $modelType,
                'model_id' => $modelId,
                'description' => "{$method} {$path}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_data' => $this->sanitizeRequestData($request->all()),
            ]);
        }

        return $response;
    }

    /**
     * Guess model name from path
     */
    private function guessModelFromPath(string $path): string
    {
        $segments = explode('/', $path);
        foreach ($segments as $segment) {
            if (in_array($segment, ['orders', 'products', 'customers', 'warehouses', 'notifications'])) {
                return rtrim($segment, 's');
            }
        }
        return 'Unknown';
    }

    /**
     * Sanitize request data (remove sensitive information)
     */
    private function sanitizeRequestData(array $data): array
    {
        $sensitive = ['password', 'password_confirmation', 'token', 'api_key'];
        
        foreach ($sensitive as $field) {
            if (isset($data[$field])) {
                $data[$field] = '***REDACTED***';
            }
        }
        
        return $data;
    }
}

