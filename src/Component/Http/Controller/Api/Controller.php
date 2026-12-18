<?php

declare(strict_types=1);

namespace Strux\Component\Http\Controller\Api;

use Strux\Component\Http\ApiResponse;
use Strux\Component\Http\Controller\Web\Controller as WebController;
use Strux\Component\Http\Response;

abstract class Controller extends WebController
{
    /**
     * Returns a 100 Continue response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function Continue(mixed $data = null, string $message = 'Continue'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_CONTINUE, $data, $message);
    }

    /**
     * Returns a 101 Switching Protocols response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function SwitchingProtocols(mixed $data = null, string $message = 'Switching Protocols'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_SWITCHING_PROTOCOLS, $data, $message);
    }

    /**
     * Returns a 102 Processing response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function Processing(mixed $data = null, string $message = 'Processing'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PROCESSING, $data, $message);
    }

    /**
     * Returns a 200 OK response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function Ok(mixed $data = null, string $message = 'Success'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_OK, $data, $message);
    }

    /**
     * Returns a 201 Created response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function Created(mixed $data = null, string $message = 'Resource created successfully'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_CREATED, $data, $message);
    }

    /**
     * Returns a 202 Accepted response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function Accepted(mixed $data = null, string $message = 'Accepted'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_ACCEPTED, $data, $message);
    }

    /**
     * Returns a 203 Non-Authoritative Information response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function NonAuthoritativeInformation(mixed $data = null, string $message = 'Non-Authoritative Information'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NON_AUTHORITATIVE_INFORMATION, $data, $message);
    }

    /**
     * Returns a 204 No Content response.
     *
     * @return ApiResponse
     */
    protected function NoContent(): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NO_CONTENT, null, 'No content');
    }

    /**
     * Returns a 205 Reset Content response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function ResetContent(mixed $data = null, string $message = 'Reset Content'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_RESET_CONTENT, $data, $message);
    }

    /**
     * Returns a 206 Partial Content response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function PartialContent(mixed $data = null, string $message = 'Partial Content'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PARTIAL_CONTENT, $data, $message);
    }

    /**
     * Returns a 207 Multi-Status response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function MultiStatus(mixed $data = null, string $message = 'Multi-Status'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_MULTI_STATUS, $data, $message);
    }

    /**
     * Returns a 208 Already Reported response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function AlreadyReported(mixed $data = null, string $message = 'Already Reported'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_ALREADY_REPORTED, $data, $message);
    }

    /**
     * Returns a 226 IM Used response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function IMUsed(mixed $data = null, string $message = 'IM Used'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_IM_USED, $data, $message);
    }

    /**
     * Returns a 300 Multiple Choices response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function MultipleChoices(mixed $data = null, string $message = 'Multiple Choices'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_MULTIPLE_CHOICES, $data, $message);
    }

    /**
     * Returns a 301 Moved Permanently response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function MovedPermanently(mixed $data = null, string $message = 'Moved Permanently'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_MOVED_PERMANENTLY, $data, $message);
    }

    /**
     * Returns a 302 Found response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function Found(mixed $data = null, string $message = 'Found'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_FOUND, $data, $message);
    }

    /**
     * Returns a 303 See Other response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function SeeOther(mixed $data = null, string $message = 'See Other'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_SEE_OTHER, $data, $message);
    }

    /**
     * Returns a 304 Not Modified response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function NotModified(mixed $data = null, string $message = 'Not Modified'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NOT_MODIFIED, $data, $message);
    }

    /**
     * Returns a 305 Use Proxy response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function UseProxy(mixed $data = null, string $message = 'Use Proxy'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_USE_PROXY, $data, $message);
    }

    /**
     * Returns a 307 Temporary Redirect response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function TemporaryRedirect(mixed $data = null, string $message = 'Temporary Redirect'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_TEMPORARY_REDIRECT, $data, $message);
    }

    /**
     * Returns a 308 Permanent Redirect response.
     *
     * @param mixed $data Optional response data.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function PermanentRedirect(mixed $data = null, string $message = 'Permanent Redirect'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PERMANENT_REDIRECT, $data, $message);
    }

    /**
     * Returns a 400 Bad Request response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function BadRequest(string $message = 'Bad Request', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_BAD_REQUEST, null, $message, $errors);
    }

    /**
     * Returns a 401 Unauthorized response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function Unauthorized(string $message = 'Unauthorized', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_UNAUTHORIZED, null, $message, $errors);
    }

    /**
     * Returns a 402 Payment Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function PaymentRequired(string $message = 'Payment Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PAYMENT_REQUIRED, null, $message, $errors);
    }

    /**
     * Returns a 403 Forbidden response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function Forbidden(string $message = 'Forbidden', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_FORBIDDEN, null, $message, $errors);
    }

    /**
     * Returns a 404 Not Found response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function NotFound(string $message = 'Resource not found', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NOT_FOUND, null, $message, $errors);
    }

    /**
     * Returns a 405 Method Not Allowed response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function MethodNotAllowed(string $message = 'Method Not Allowed', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_METHOD_NOT_ALLOWED, null, $message, $errors);
    }

    /**
     * Returns a 406 Not Acceptable response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function NotAcceptable(string $message = 'Not Acceptable', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NOT_ACCEPTABLE, null, $message, $errors);
    }

    /**
     * Returns a 407 Proxy Authentication Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function ProxyAuthenticationRequired(string $message = 'Proxy Authentication Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PROXY_AUTHENTICATION_REQUIRED, null, $message, $errors);
    }

    /**
     * Returns a 408 Request Timeout response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function RequestTimeout(string $message = 'Request Timeout', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_REQUEST_TIMEOUT, null, $message, $errors);
    }

    /**
     * Returns a 409 Conflict response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function Conflict(string $message = 'Conflict', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_CONFLICT, null, $message, $errors);
    }

    /**
     * Returns a 410 Gone response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function Gone(string $message = 'Gone', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_GONE, null, $message, $errors);
    }

    /**
     * Returns a 411 Length Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function LengthRequired(string $message = 'Length Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_LENGTH_REQUIRED, null, $message, $errors);
    }

    /**
     * Returns a 412 Precondition Failed response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function PreconditionFailed(string $message = 'Precondition Failed', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PRECONDITION_FAILED, null, $message, $errors);
    }

    /**
     * Returns a 413 Payload Too Large response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function PayloadTooLarge(string $message = 'Payload Too Large', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PAYLOAD_TOO_LARGE, null, $message, $errors);
    }

    /**
     * Returns a 414 URI Too Long response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function URITooLong(string $message = 'URI Too Long', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_URI_TOO_LONG, null, $message, $errors);
    }

    /**
     * Returns a 415 Unsupported Media Type response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function UnsupportedMediaType(string $message = 'Unsupported Media Type', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_UNSUPPORTED_MEDIA_TYPE, null, $message, $errors);
    }

    /**
     * Returns a 416 Range Not Satisfiable response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function RangeNotSatisfiable(string $message = 'Range Not Satisfiable', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_RANGE_NOT_SATISFIABLE, null, $message, $errors);
    }

    /**
     * Returns a 417 Expectation Failed response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function ExpectationFailed(string $message = 'Expectation Failed', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_EXPECTATION_FAILED, null, $message, $errors);
    }

    /**
     * Returns a 418 I'm a teapot response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function ImATeapot(string $message = "I'm a teapot", ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_I_AM_A_TEAPOT, null, $message, $errors);
    }

    /**
     * Returns a 421 Misdirected Request response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function MisdirectedRequest(string $message = 'Misdirected Request', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_MISDIRECTED_REQUEST, null, $message, $errors);
    }

    /**
     * Returns a 422 Unprocessable Entity response, typically for validation errors.
     *
     * @param array $errors An array of validation errors.
     * @param string $message A summary message.
     * @return ApiResponse
     */
    protected function UnprocessableEntity(array $errors, string $message = 'The given data was invalid.'): ApiResponse
    {
        return new ApiResponse(Response::HTTP_UNPROCESSABLE_ENTITY, null, $message, $errors);
    }

    /**
     * Returns a 423 Locked response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function Locked(string $message = 'Locked', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_LOCKED, null, $message, $errors);
    }

    /**
     * Returns a 424 Failed Dependency response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function FailedDependency(string $message = 'Failed Dependency', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_FAILED_DEPENDENCY, null, $message, $errors);
    }

    /**
     * Returns a 425 Too Early response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function TooEarly(string $message = 'Too Early', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_TOO_EARLY, null, $message, $errors);
    }

    /**
     * Returns a 426 Upgrade Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function UpgradeRequired(string $message = 'Upgrade Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_UPGRADE_REQUIRED, null, $message, $errors);
    }

    /**
     * Returns a 428 Precondition Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function PreconditionRequired(string $message = 'Precondition Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_PRECONDITION_REQUIRED, null, $message, $errors);
    }

    /**
     * Returns a 429 Too Many Requests response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function TooManyRequests(string $message = 'Too Many Requests', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_TOO_MANY_REQUESTS, null, $message, $errors);
    }

    /**
     * Returns a 431 Request Header Fields Too Large response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function RequestHeaderFieldsTooLarge(string $message = 'Request Header Fields Too Large', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_REQUEST_HEADER_FIELDS_TOO_LARGE, null, $message, $errors);
    }

    /**
     * Returns a 451 Unavailable For Legal Reasons response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function UnavailableForLegalReasons(string $message = 'Unavailable For Legal Reasons', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_UNAVAILABLE_FOR_LEGAL_REASONS, null, $message, $errors);
    }

    /**
     * Returns a 500 Internal Server Error response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function InternalServerError(string $message = 'Internal server error.', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_INTERNAL_SERVER_ERROR, null, $message, $errors);
    }

    /**
     * Returns a 501 Not Implemented response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function NotImplemented(string $message = 'Not Implemented', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NOT_IMPLEMENTED, null, $message, $errors);
    }

    /**
     * Returns a 502 Bad Gateway response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function BadGateway(string $message = 'Bad Gateway', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_BAD_GATEWAY, null, $message, $errors);
    }

    /**
     * Returns a 503 Service Unavailable response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function ServiceUnavailable(string $message = 'Service Unavailable', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_SERVICE_UNAVAILABLE, null, $message, $errors);
    }

    /**
     * Returns a 504 Gateway Timeout response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function GatewayTimeout(string $message = 'Gateway Timeout', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_GATEWAY_TIMEOUT, null, $message, $errors);
    }

    /**
     * Returns a 505 HTTP Version Not Supported response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function HTTPVersionNotSupported(string $message = 'HTTP Version Not Supported', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_VERSION_NOT_SUPPORTED, null, $message, $errors);
    }

    /**
     * Returns a 506 Variant Also Negotiates response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function VariantAlsoNegotiates(string $message = 'Variant Also Negotiates', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_VARIANT_ALSO_NEGOTIATES, null, $message, $errors);
    }

    /**
     * Returns a 507 Insufficient Storage response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function InsufficientStorage(string $message = 'Insufficient Storage', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_INSUFFICIENT_STORAGE, null, $message, $errors);
    }

    /**
     * Returns a 508 Loop Detected response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function LoopDetected(string $message = 'Loop Detected', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_LOOP_DETECTED, null, $message, $errors);
    }

    /**
     * Returns a 510 Not Extended response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function NotExtended(string $message = 'Not Extended', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NOT_EXTENDED, null, $message, $errors);
    }

    /**
     * Returns a 511 Network Authentication Required response.
     *
     * @param string $message A summary message.
     * @param array|null $errors Optional error details.
     * @return ApiResponse
     */
    protected function NetworkAuthenticationRequired(string $message = 'Network Authentication Required', ?array $errors = null): ApiResponse
    {
        return new ApiResponse(Response::HTTP_NETWORK_AUTHENTICATION_REQUIRED, null, $message, $errors);
    }
}
