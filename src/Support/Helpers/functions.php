<?php

declare(strict_types=1);

use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Strux\Auth\Auth;
use Strux\Component\Config\Config;
use Strux\Component\Debug\HtmlDumper;
use Strux\Component\Http\ApiResponse;
use Strux\Component\Http\Request;
use Strux\Component\Http\Response;
use Strux\Component\Routing\Router;
use Strux\Component\Session\SessionInterface;
use Strux\Component\View\ViewInterface;
use Strux\Support\ContainerBridge;
use Strux\Support\Helpers\FlashInterface;
use Strux\Support\Helpers\SafeHtml;

if (!function_exists('container')) {
    function container(?string $id = null): mixed
    {
        if ($id === null) {
            return ContainerBridge::getContainer();
        }
        return ContainerBridge::get($id);
    }
}

if (!function_exists('request')) {
    function request(): Request
    {
        return ContainerBridge::get(Request::class);
    }
}

if (!function_exists('response')) {
    function response(string $content = '', int $status = 200, array $headers = []): Response
    {
        return new Response($content, $status, $headers);
    }
}

if (!function_exists('view')) {
    function view(string $filename, array $data = [], int $status = 200): Response
    {
        /** @var ViewInterface $viewEngine */
        $viewEngine = ContainerBridge::get(ViewInterface::class);

        try {
            $currentRequest = ContainerBridge::get(ServerRequestInterface::class);
            if ($currentRequest->getAttribute('csrf_token') && $currentRequest->getAttribute('csrf_field_name')) {
                $data['csrf_token'] = $currentRequest->getAttribute('csrf_token');
                $data['csrf_field_name'] = $currentRequest->getAttribute('csrf_field_name');
            }
        } catch (Throwable $e) {
            if (ContainerBridge::has(LoggerInterface::class)) {
                ContainerBridge::get(LoggerInterface::class)
                    ->debug('CSRF token not added to view data via helper: ServerRequestInterface not found in container.');
            }
        }

        if (ContainerBridge::has(Auth::class)) {
            $data['auth'] = ContainerBridge::get(Auth::class);
        }
        if (ContainerBridge::has(FlashInterface::class)) {
            $data['flash'] = ContainerBridge::get(FlashInterface::class);
        }


        $content = $viewEngine->render($filename, $data);

        $response = new Response($content, $status);
        $response->setHeader('Content-Type', 'text/html; charset=utf-8');
        return $response;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $uri, int $status = 302): Response
    {
        return response()->redirect($uri, $status);
    }
}

if (!function_exists('redirectWith')) {
    function redirectWith(
        string $uri,
        array $messages = [],
        int $status = 302,
        bool $isRouteName = false,
        array $routeParams = []
    ): Response {
        /** @var FlashInterface $flash */
        $flash = ContainerBridge::get(FlashInterface::class);
        if ($flash) {
            foreach ($messages as $type => $message) {
                $flash->set((string) $type, $message);
            }
        } elseif (!empty($messages)) {
            if (ContainerBridge::has(LoggerInterface::class)) {
                ContainerBridge::get(LoggerInterface::class)
                    ->warning("FlashService not available, cannot flash messages for redirect.", [
                        'messages' => $messages
                    ]);
            }
        }

        $targetUri = $uri;
        if ($isRouteName) {
            /** @var Router $router */
            $router = ContainerBridge::get(Router::class);
            try {
                $targetUri = $router->route($uri, $routeParams);
            } catch (InvalidArgumentException $e) {
                ContainerBridge::get(LoggerInterface::class)
                    ->error("Failed to generate route for redirectWith: " . $e->getMessage(), [
                        'route_name' => $uri,
                        'exception' => $e
                    ]);
                $targetUri = '/';
            }
        }
        return redirect($targetUri, $status);
    }
}

if (!function_exists('to_route')) {
    function to_route(
        string $routeName,
        array $parameters = [],
        int $status = 302,
        array $flashMessages = []
    ): Response {
        return redirectWith(
            uri: $routeName,
            messages: $flashMessages,
            status: $status,
            isRouteName: true,
            routeParams: $parameters
        );
    }
}

if (!function_exists('route')) {
    /**
     * Generate a URL for a named route.
     */
    function route(string $routeName, array $queryParams = [], string $method = 'GET'): string
    {
        if (!ContainerBridge::has(Router::class)) {
            ContainerBridge::get(LoggerInterface::class)
                ->error("Router not found in container. Cannot generate route for '$routeName'.");
            throw new RuntimeException("Router service not available for URL generation.");
        }
        /** @var Router $router */
        $router = ContainerBridge::get(Router::class);
        return url($router->route($routeName, $queryParams, $method));
    }
}

if (!function_exists('json')) {
    function json(
        mixed $data,
        int $status = 200,
        array $headers = [],
        int $encodingOptions = 0
    ): Response {
        return response()->json($data, $status, $headers, $encodingOptions);
    }
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $_ENV)) {
            $value = $_ENV[$key];
        } elseif (array_key_exists($key, $_SERVER)) {
            $value = $_SERVER[$key];
        } else {
            $value = getenv($key);
        }
        if ($value === false) {
            return $default;
        }
        return match (strtolower((string) $value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'empty', '(empty)' => '',
            'null', '(null)' => null,
            default => $value,
        };
    }
}

if (!function_exists('config')) {
    /**
     * Access etc/config values.
     */
    function config(string $key = '', mixed $default = null): mixed
    {
        /** @var Config $configService */
        $configService = ContainerBridge::get(Config::class);
        if (!empty($key)) {
            return $configService->get($key, $default);
        }
        return $configService;
    }
}

if (!function_exists('class_uses_recursive')) {
    /**
     * Returns all traits used by a class, its parent classes and trait of traits.
     *
     * @param object|string $class
     * @return array
     */
    function class_uses_recursive(object|string $class): array
    {
        if (is_object($class)) {
            $class = get_class($class);
        }

        $results = [];

        foreach (array_reverse(class_parents($class)) + [$class => $class] as $class) {
            $results += trait_uses_recursive($class);
        }

        return array_unique($results);
    }
}

if (!function_exists('trait_uses_recursive')) {
    /**
     * Returns all traits used by a trait.
     *
     * @param string $trait
     * @return array
     */
    function trait_uses_recursive(string $trait): array
    {
        $traits = class_uses($trait) ?: [];

        foreach ($traits as $usedTrait) {
            $traits += trait_uses_recursive($usedTrait);
        }

        return $traits;
    }
}

if (!function_exists('class_basename')) {
    /**
     * Get the class "basename" of the given object / class.
     *
     * @param string|object $class
     * @return string
     */
    function class_basename(string|object $class): string
    {
        $class = is_object($class) ? get_class($class) : $class;

        return basename(str_replace('\\', '/', $class));
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        static $cachedBaseUrl = null;

        if ($cachedBaseUrl === null) {
            try {
                if (class_exists(ContainerBridge::class) && ContainerBridge::has(Config::class)) {
                    $cachedBaseUrl = ContainerBridge::get(Config::class)->get('app.url', '');
                }
            } catch (Throwable $e) {
                // Ignore errors and fallback to other methods
            }

            if (empty($cachedBaseUrl)) {
                $cachedBaseUrl = rtrim(env('APP_URL') ?: '', '/');
            }

            if (empty($cachedBaseUrl)) {
                $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? 80) == 443 ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
                $requestUri = $_SERVER['REQUEST_URI'] ?? '';

                if (str_starts_with($requestUri, $scriptName)) {
                    $base = $scriptName;
                } else {
                    $base = rtrim(dirname($scriptName), '/\\');
                }
                $cachedBaseUrl = $scheme . '://' . $host . $base;
            }
        }

        return rtrim($cachedBaseUrl, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $filepath): string
    {
        return url('assets/' . ltrim($filepath, '/'));
    }
}

if (!function_exists('storage_path')) {
    /**
     * Get the full filesystem path to the storage directory.
     * Often used for internal file operations (saving, reading).
     */
    function storage_path(string $path = ''): string
    {
        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
        return rtrim($root, '/\\') . '/storage/' . ltrim($path, '/\\');
    }
}

if (!function_exists('storage_url')) {
    /**
     * Get the public URL for a file stored in the public/web storage.
     * Uses the 'web' disk configuration by default.
     */
    function storage_url(string $path = ''): string
    {
        static $storageBaseUrl = null;

        if ($storageBaseUrl === null) {
            try {
                if (class_exists(ContainerBridge::class) && ContainerBridge::has(Config::class)) {
                    $config = ContainerBridge::get(Config::class);
                    $storageBaseUrl = $config->get('filesystems.disks.web.url');
                }
            } catch (Throwable $e) {
                // Fallback if container/config fails
            }

            if (empty($storageBaseUrl)) {
                $storageBaseUrl = url('storage');
            }
        }

        return rtrim($storageBaseUrl, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('es_')) {
    function es_(mixed $value = null): string|\DateTimeInterface
    {
        if ($value instanceof SafeHtml) {
            return (string) $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if ($value === null || $value === '') {
            return '';
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('safe_')) {
    function safe_(mixed $value = null): SafeHtml
    {
        $html = $value === null ? '' : (string) $value;
        $allowedTags = '<p><a><br><strong><em><li><ul><ol><b><i><u><span><div><h1><h2><h3><h4><h5><h6><small><blockquote><code><pre><img><hr><table><thead><tbody><tr><th><td>';
        $cleanHtml = strip_tags($html, $allowedTags);
        $cleanHtml = preg_replace('/on\w+="[^"]*"/i', '', $cleanHtml);
        return new SafeHtml($cleanHtml);
    }
}

if (!function_exists('formatDateTime')) {
    function formatDateTime($value, string $format = 'l, F jS, Y (H:i)'): string
    {
        try {
            if (empty($value))
                return '';
            $timestamp = is_numeric($value) ? (int) $value : strtotime((string) $value);
            if ($timestamp === false)
                return (string) $value;
            return date($format, $timestamp);
        } catch (Throwable $e) {
            return (string) $value;
        }
    }
}

if (!function_exists('time_ago')) {
    function time_ago(string|DateTimeInterface $datetime, bool $full = false): string
    {
        $now = new DateTime();
        if ($datetime instanceof DateTimeInterface) {
            $ago = $datetime;
        } else {
            $ago = new DateTime($datetime);
        }

        $diff = $now->diff($ago);

        $units = [
            'year' => $diff->y,
            'month' => $diff->m,
            'week' => intdiv($diff->d, 7),
            'day' => $diff->d % 7,
            'hour' => $diff->h,
            'minute' => $diff->i,
            'second' => $diff->s,
        ];

        $parts = [];
        foreach ($units as $unit => $amount) {
            if ($amount > 0) {
                $parts[] = $amount . ' ' . $unit . ($amount > 1 ? 's' : '');
            }
        }

        if (!$full) {
            $parts = array_slice($parts, 0, 1);
        }

        return $parts ? implode(', ', $parts) . ' ago' : 'just now';
    }
}

if (!function_exists('isActive')) {
    function isActive(string $path, string $className = 'active'): string
    {
        try {
            return request()->getPath() === '/' . ltrim($path, '/') ? $className : '';
        } catch (Throwable $e) {
            return '';
        }
    }
}

if (!function_exists('cache')) {
    function cache(?string $key = null, mixed $default = null): mixed
    {
        /** @var CacheInterface $cache */
        $cache = ContainerBridge::get(CacheInterface::class);
        if ($key !== null) {
            return $cache->get($key, $default);
        }
        return $cache;
    }
}

if (!function_exists('logger')) {
    function logger(): LoggerInterface
    {
        return ContainerBridge::get(LoggerInterface::class);
    }
}

if (!function_exists('session')) {
    function session(): SessionInterface
    {
        return ContainerBridge::get(SessionInterface::class);
    }
}

if (!function_exists('auth')) {
    function auth(): Auth
    {
        return ContainerBridge::get(Auth::class);
    }
}

if (!function_exists('flash')) {
    function flash(): FlashInterface
    {
        return ContainerBridge::get(FlashInterface::class);
    }
}

if (!function_exists('method_override')) {
    function method_override(string $method): string
    {
        $allowedMethods = ['PUT', 'PATCH', 'DELETE'];
        $input = '';
        if (in_array(strtoupper($method), $allowedMethods, true)) {
            $input .= '<input type="hidden" name="_method" value="' . strtoupper($method) . '">';
        }
        return $input;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(bool $htmlTag = true): string
    {
        try {
            $token = \request()->getAttribute('csrf_token');
            $fieldName = \request()->getAttribute('csrf_field_name', '_csrf_token');

            if ($token && !$htmlTag) {
                return $token;
            }

            if ($token && $fieldName) {
                return '<input type="hidden" name="' . es_($fieldName) . '" value="' . es_($token) . '">';
            }
        } catch (Throwable $e) {
            if (ContainerBridge::has(LoggerInterface::class)) {
                ContainerBridge::get(LoggerInterface::class)
                    ->warning("CSRF token field helper failed: " . $e->getMessage());
            }
        }
        return '';
    }
}

if (!function_exists('dump')) {
    /**
     * Dumps information about one or more variables in a styled HTML format.
     *
     * @param mixed ...$vars Variables to dump.
     * @return void
     */
    function dump(...$vars): void
    {
        HtmlDumper::dump(...$vars);
    }
}

if (!function_exists('dd')) {
    /**
     * Dumps information about one or more variables and end execution of the script.
     *
     * @param mixed ...$vars Variables to dump.
     * @return void
     */
    function dd(...$vars): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        HtmlDumper::dd(...$vars);
    }
}

if (!function_exists('app')) {
    /**
     * Get the Application instance.
     *
     * @return \Strux\Foundation\Application
     */
    function app(): \Strux\Foundation\Application
    {
        $application = ContainerBridge::getApplication();
        if ($application !== null) {
            return $application;
        }

        if (ContainerBridge::hasContainer()) {
            throw new \LogicException('The application is not available yet during bootstrap.');
        }

        if (!defined('ROOT_PATH')) {
            throw new \RuntimeException('Define ROOT_PATH before calling app().');
        }

        $appClass = class_exists(\App\App::class)
            && is_subclass_of(\App\App::class, \Strux\Foundation\Application::class)
            ? \App\App::class
            : null;

        return \Strux\Bootstrapping\Kernel::create(rootPath: ROOT_PATH, appClass: $appClass);
    }
}

if (!function_exists('db')) {
    /**
     * Get a fresh ad-hoc query builder.
     *
     * @return \Strux\Component\Database\ORM\Adhoc
     */
    function db(): \Strux\Component\Database\ORM\Adhoc
    {
        return ContainerBridge::get('db.query');
    }
}

if (!function_exists('user')) {
    /**
     * Get the currently authenticated user.
     *
     * @return \Strux\Auth\Entity\User|\App\Domain\Identity\Entity\User|null
     */
    function user()
    {
        return auth()->user();
    }
}

/*
|--------------------------------------------------------------------------
| API Response Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('ContinueResponse')) {
    /**
     * Returns a 100 Continue response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function ContinueResponse(mixed $data = null, string $message = 'Continue'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_CONTINUE, $data, $message);
    }
}

if (!function_exists('SwitchingProtocols')) {
    /**
     * Returns a 101 Switching Protocols response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function SwitchingProtocols(mixed $data = null, string $message = 'Switching Protocols'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_SWITCHING_PROTOCOLS, $data, $message);
    }
}

if (!function_exists('Processing')) {
    /**
     * Returns a 102 Processing response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function Processing(mixed $data = null, string $message = 'Processing'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PROCESSING, $data, $message);
    }
}

if (!function_exists('Ok')) {
    /**
     * Returns a 200 OK response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function Ok(mixed $data = null, string $message = 'Success'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_OK, $data, $message);
    }
}

if (!function_exists('Created')) {
    /**
     * Returns a 201 Created response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function Created(mixed $data = null, string $message = 'Resource created successfully'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_CREATED, $data, $message);
    }
}

if (!function_exists('Accepted')) {
    /**
     * Returns a 202 Accepted response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function Accepted(mixed $data = null, string $message = 'Accepted'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_ACCEPTED, $data, $message);
    }
}

if (!function_exists('NonAuthoritativeInformation')) {
    /**
     * Returns a 203 Non-Authoritative Information response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function NonAuthoritativeInformation(mixed $data = null, string $message = 'Non-Authoritative Information'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NON_AUTHORITATIVE_INFORMATION, $data, $message);
    }
}

if (!function_exists('NoContent')) {
    /**
     * Returns a 204 No Content response.
     *
     * @return ApiResponse
     */
    function NoContent(): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NO_CONTENT, null, 'No content');
    }
}

if (!function_exists('ResetContent')) {
    /**
     * Returns a 205 Reset Content response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function ResetContent(mixed $data = null, string $message = 'Reset Content'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_RESET_CONTENT, $data, $message);
    }
}

if (!function_exists('PartialContent')) {
    /**
     * Returns a 206 Partial Content response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function PartialContent(mixed $data = null, string $message = 'Partial Content'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PARTIAL_CONTENT, $data, $message);
    }
}

if (!function_exists('MultiStatus')) {
    /**
     * Returns a 207 Multi-Status response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function MultiStatus(mixed $data = null, string $message = 'Multi-Status'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_MULTI_STATUS, $data, $message);
    }
}

if (!function_exists('AlreadyReported')) {
    /**
     * Returns a 208 Already Reported response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function AlreadyReported(mixed $data = null, string $message = 'Already Reported'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_ALREADY_REPORTED, $data, $message);
    }
}

if (!function_exists('IMUsed')) {
    /**
     * Returns a 226 IM Used response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function IMUsed(mixed $data = null, string $message = 'IM Used'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_IM_USED, $data, $message);
    }
}

if (!function_exists('MultipleChoices')) {
    /**
     * Returns a 300 Multiple Choices response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function MultipleChoices(mixed $data = null, string $message = 'Multiple Choices'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_MULTIPLE_CHOICES, $data, $message);
    }
}

if (!function_exists('MovedPermanently')) {
    /**
     * Returns a 301 Moved Permanently response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function MovedPermanently(mixed $data = null, string $message = 'Moved Permanently'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_MOVED_PERMANENTLY, $data, $message);
    }
}

if (!function_exists('Found')) {
    /**
     * Returns a 302 Found response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function Found(mixed $data = null, string $message = 'Found'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_FOUND, $data, $message);
    }
}

if (!function_exists('SeeOther')) {
    /**
     * Returns a 303 See Other response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function SeeOther(mixed $data = null, string $message = 'See Other'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_SEE_OTHER, $data, $message);
    }
}

if (!function_exists('NotModified')) {
    /**
     * Returns a 304 Not Modified response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function NotModified(mixed $data = null, string $message = 'Not Modified'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NOT_MODIFIED, $data, $message);
    }
}

if (!function_exists('UseProxy')) {
    /**
     * Returns a 305 Use Proxy response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function UseProxy(mixed $data = null, string $message = 'Use Proxy'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_USE_PROXY, $data, $message);
    }
}

if (!function_exists('TemporaryRedirect')) {
    /**
     * Returns a 307 Temporary Redirect response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function TemporaryRedirect(mixed $data = null, string $message = 'Temporary Redirect'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_TEMPORARY_REDIRECT, $data, $message);
    }
}

if (!function_exists('PermanentRedirect')) {
    /**
     * Returns a 308 Permanent Redirect response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function PermanentRedirect(mixed $data = null, string $message = 'Permanent Redirect'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PERMANENT_REDIRECT, $data, $message);
    }
}

if (!function_exists('BadRequest')) {
    /**
     * Returns a 400 Bad Request response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function BadRequest(string $message = 'Bad Request', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_BAD_REQUEST, null, $message, $errors);
    }
}

if (!function_exists('Unauthorized')) {
    /**
     * Returns a 401 Unauthorized response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function Unauthorized(string $message = 'Unauthorized', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_UNAUTHORIZED, null, $message, $errors);
    }
}

if (!function_exists('PaymentRequired')) {
    /**
     * Returns a 402 Payment Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function PaymentRequired(string $message = 'Payment Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PAYMENT_REQUIRED, null, $message, $errors);
    }
}

if (!function_exists('Forbidden')) {
    /**
     * Returns a 403 Forbidden response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function Forbidden(string $message = 'Forbidden', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_FORBIDDEN, null, $message, $errors);
    }
}

if (!function_exists('NotFound')) {
    /**
     * Returns a 404 Not Found response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function NotFound(string $message = 'Resource not found', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NOT_FOUND, null, $message, $errors);
    }
}

if (!function_exists('MethodNotAllowed')) {
    /**
     * Returns a 405 Method Not Allowed response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function MethodNotAllowed(string $message = 'Method Not Allowed', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_METHOD_NOT_ALLOWED, null, $message, $errors);
    }
}

if (!function_exists('NotAcceptable')) {
    /**
     * Returns a 406 Not Acceptable response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function NotAcceptable(string $message = 'Not Acceptable', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NOT_ACCEPTABLE, null, $message, $errors);
    }
}

if (!function_exists('ProxyAuthenticationRequired')) {
    /**
     * Returns a 407 Proxy Authentication Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function ProxyAuthenticationRequired(string $message = 'Proxy Authentication Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PROXY_AUTHENTICATION_REQUIRED, null, $message, $errors);
    }
}

if (!function_exists('RequestTimeout')) {
    /**
     * Returns a 408 Request Timeout response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function RequestTimeout(string $message = 'Request Timeout', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_REQUEST_TIMEOUT, null, $message, $errors);
    }
}

if (!function_exists('Conflict')) {
    /**
     * Returns a 409 Conflict response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function Conflict(string $message = 'Conflict', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_CONFLICT, null, $message, $errors);
    }
}

if (!function_exists('Gone')) {
    /**
     * Returns a 410 Gone response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function Gone(string $message = 'Gone', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_GONE, null, $message, $errors);
    }
}

if (!function_exists('LengthRequired')) {
    /**
     * Returns a 411 Length Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function LengthRequired(string $message = 'Length Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_LENGTH_REQUIRED, null, $message, $errors);
    }
}

if (!function_exists('PreconditionFailed')) {
    /**
     * Returns a 412 Precondition Failed response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function PreconditionFailed(string $message = 'Precondition Failed', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PRECONDITION_FAILED, null, $message, $errors);
    }
}

if (!function_exists('PayloadTooLarge')) {
    /**
     * Returns a 413 Payload Too Large response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function PayloadTooLarge(string $message = 'Payload Too Large', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PAYLOAD_TOO_LARGE, null, $message, $errors);
    }
}

if (!function_exists('URITooLong')) {
    /**
     * Returns a 414 URI Too Long response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function URITooLong(string $message = 'URI Too Long', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_URI_TOO_LONG, null, $message, $errors);
    }
}

if (!function_exists('UnsupportedMediaType')) {
    /**
     * Returns a 415 Unsupported Media Type response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function UnsupportedMediaType(string $message = 'Unsupported Media Type', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_UNSUPPORTED_MEDIA_TYPE, null, $message, $errors);
    }
}

if (!function_exists('RangeNotSatisfiable')) {
    /**
     * Returns a 416 Range Not Satisfiable response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function RangeNotSatisfiable(string $message = 'Range Not Satisfiable', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_RANGE_NOT_SATISFIABLE, null, $message, $errors);
    }
}

if (!function_exists('ExpectationFailed')) {
    /**
     * Returns a 417 Expectation Failed response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function ExpectationFailed(string $message = 'Expectation Failed', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_EXPECTATION_FAILED, null, $message, $errors);
    }
}

if (!function_exists('ImATeapot')) {
    /**
     * Returns a 418 I'm a teapot response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function ImATeapot(string $message = "I'm a teapot", ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_I_AM_A_TEAPOT, null, $message, $errors);
    }
}

if (!function_exists('MisdirectedRequest')) {
    /**
     * Returns a 421 Misdirected Request response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function MisdirectedRequest(string $message = 'Misdirected Request', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_MISDIRECTED_REQUEST, null, $message, $errors);
    }
}

if (!function_exists('UnprocessableEntity')) {
    /**
     * Returns a 422 Unprocessable Entity response, typically for validation errors.
     *
     * @param array $errors An array of validation errors.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    function UnprocessableEntity(array $errors, string $message = 'The given data was invalid.'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_UNPROCESSABLE_ENTITY, null, $message, $errors);
    }
}

if (!function_exists('Locked')) {
    /**
     * Returns a 423 Locked response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function Locked(string $message = 'Locked', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_LOCKED, null, $message, $errors);
    }
}

if (!function_exists('FailedDependency')) {
    /**
     * Returns a 424 Failed Dependency response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function FailedDependency(string $message = 'Failed Dependency', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_FAILED_DEPENDENCY, null, $message, $errors);
    }
}

if (!function_exists('TooEarly')) {
    /**
     * Returns a 425 Too Early response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function TooEarly(string $message = 'Too Early', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_TOO_EARLY, null, $message, $errors);
    }
}

if (!function_exists('UpgradeRequired')) {
    /**
     * Returns a 426 Upgrade Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function UpgradeRequired(string $message = 'Upgrade Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_UPGRADE_REQUIRED, null, $message, $errors);
    }
}

if (!function_exists('PreconditionRequired')) {
    /**
     * Returns a 428 Precondition Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function PreconditionRequired(string $message = 'Precondition Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PRECONDITION_REQUIRED, null, $message, $errors);
    }
}

if (!function_exists('TooManyRequests')) {
    /**
     * Returns a 429 Too Many Requests response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function TooManyRequests(string $message = 'Too Many Requests', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_TOO_MANY_REQUESTS, null, $message, $errors);
    }
}

if (!function_exists('RequestHeaderFieldsTooLarge')) {
    /**
     * Returns a 431 Request Header Fields Too Large response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function RequestHeaderFieldsTooLarge(string $message = 'Request Header Fields Too Large', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_REQUEST_HEADER_FIELDS_TOO_LARGE, null, $message, $errors);
    }
}

if (!function_exists('UnavailableForLegalReasons')) {
    /**
     * Returns a 451 Unavailable For Legal Reasons response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function UnavailableForLegalReasons(string $message = 'Unavailable For Legal Reasons', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_UNAVAILABLE_FOR_LEGAL_REASONS, null, $message, $errors);
    }
}

if (!function_exists('InternalServerError')) {
    /**
     * Returns a 500 Internal Server Error response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function InternalServerError(string $message = 'Internal server error.', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_INTERNAL_SERVER_ERROR, null, $message, $errors);
    }
}

if (!function_exists('NotImplemented')) {
    /**
     * Returns a 501 Not Implemented response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function NotImplemented(string $message = 'Not Implemented', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NOT_IMPLEMENTED, null, $message, $errors);
    }
}

if (!function_exists('BadGateway')) {
    /**
     * Returns a 502 Bad Gateway response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function BadGateway(string $message = 'Bad Gateway', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_BAD_GATEWAY, null, $message, $errors);
    }
}

if (!function_exists('ServiceUnavailable')) {
    /**
     * Returns a 503 Service Unavailable response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function ServiceUnavailable(string $message = 'Service Unavailable', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_SERVICE_UNAVAILABLE, null, $message, $errors);
    }
}

if (!function_exists('GatewayTimeout')) {
    /**
     * Returns a 504 Gateway Timeout response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function GatewayTimeout(string $message = 'Gateway Timeout', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_GATEWAY_TIMEOUT, null, $message, $errors);
    }
}

if (!function_exists('HTTPVersionNotSupported')) {
    /**
     * Returns a 505 HTTP Version Not Supported response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function HTTPVersionNotSupported(string $message = 'HTTP Version Not Supported', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_VERSION_NOT_SUPPORTED, null, $message, $errors);
    }
}

if (!function_exists('VariantAlsoNegotiates')) {
    /**
     * Returns a 506 Variant Also Negotiates response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function VariantAlsoNegotiates(string $message = 'Variant Also Negotiates', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_VARIANT_ALSO_NEGOTIATES, null, $message, $errors);
    }
}

if (!function_exists('InsufficientStorage')) {
    /**
     * Returns a 507 Insufficient Storage response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function InsufficientStorage(string $message = 'Insufficient Storage', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_INSUFFICIENT_STORAGE, null, $message, $errors);
    }
}

if (!function_exists('LoopDetected')) {
    /**
     * Returns a 508 Loop Detected response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function LoopDetected(string $message = 'Loop Detected', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_LOOP_DETECTED, null, $message, $errors);
    }
}

if (!function_exists('NotExtended')) {
    /**
     * Returns a 510 Not Extended response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function NotExtended(string $message = 'Not Extended', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NOT_EXTENDED, null, $message, $errors);
    }
}

if (!function_exists('NetworkAuthenticationRequired')) {
    /**
     * Returns a 511 Network Authentication Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    function NetworkAuthenticationRequired(string $message = 'Network Authentication Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NETWORK_AUTHENTICATION_REQUIRED, null, $message, $errors);
    }
}
