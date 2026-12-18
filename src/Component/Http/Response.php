<?php

declare(strict_types=1);

namespace Strux\Component\Http;

use DateTimeZone;
use InvalidArgumentException;
use JsonException;
use Psr\Http\Message\ResponseInterface as Psr7ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface as Psr17StreamFactoryInterface;

class Response
{
	/**
	 * Standard HTTP status codes.
	 */
	public const int HTTP_CONTINUE = 100;
	public const int HTTP_SWITCHING_PROTOCOLS = 101;
	public const int HTTP_PROCESSING = 102;
	public const int HTTP_OK = 200;
	public const int HTTP_CREATED = 201;
	public const int HTTP_ACCEPTED = 202;
	public const int HTTP_NON_AUTHORITATIVE_INFORMATION = 203;
	public const int HTTP_NO_CONTENT = 204;
	public const int HTTP_RESET_CONTENT = 205;
	public const int HTTP_PARTIAL_CONTENT = 206;
	public const int HTTP_MULTI_STATUS = 207;
	public const int HTTP_ALREADY_REPORTED = 208;
	public const int HTTP_IM_USED = 226;
	public const int HTTP_MULTIPLE_CHOICES = 300;
	public const int HTTP_MOVED_PERMANENTLY = 301;
	public const int HTTP_FOUND = 302;
	public const int HTTP_SEE_OTHER = 303;
	public const int HTTP_NOT_MODIFIED = 304;
	public const int HTTP_USE_PROXY = 305;
	public const int HTTP_TEMPORARY_REDIRECT = 307;
	public const int HTTP_PERMANENT_REDIRECT = 308;
	public const int HTTP_BAD_REQUEST = 400;
	public const int HTTP_UNAUTHORIZED = 401;
	public const int HTTP_PAYMENT_REQUIRED = 402;
	public const int HTTP_FORBIDDEN = 403;
	public const int HTTP_NOT_FOUND = 404;
	public const int HTTP_METHOD_NOT_ALLOWED = 405;
	public const int HTTP_NOT_ACCEPTABLE = 406;
	public const int HTTP_PROXY_AUTHENTICATION_REQUIRED = 407;
	public const int HTTP_REQUEST_TIMEOUT = 408;
	public const int HTTP_CONFLICT = 409;
	public const int HTTP_GONE = 410;
	public const int HTTP_LENGTH_REQUIRED = 411;
	public const int HTTP_PRECONDITION_FAILED = 412;
	public const int HTTP_PAYLOAD_TOO_LARGE = 413;
	public const int HTTP_URI_TOO_LONG = 414;
	public const int HTTP_UNSUPPORTED_MEDIA_TYPE = 415;
	public const int HTTP_RANGE_NOT_SATISFIABLE = 416;
	public const int HTTP_EXPECTATION_FAILED = 417;
	public const int HTTP_I_AM_A_TEAPOT = 418;
	public const int HTTP_MISDIRECTED_REQUEST = 421;
	public const int HTTP_UNPROCESSABLE_ENTITY = 422;
	public const int HTTP_LOCKED = 423;
	public const int HTTP_FAILED_DEPENDENCY = 424;
	public const int HTTP_TOO_EARLY = 425;
	public const int HTTP_UPGRADE_REQUIRED = 426;
	public const int HTTP_PRECONDITION_REQUIRED = 428;
	public const int HTTP_TOO_MANY_REQUESTS = 429;
	public const int HTTP_REQUEST_HEADER_FIELDS_TOO_LARGE = 431;
	public const int HTTP_UNAVAILABLE_FOR_LEGAL_REASONS = 451;
	public const int HTTP_INTERNAL_SERVER_ERROR = 500;
	public const int HTTP_NOT_IMPLEMENTED = 501;
	public const int HTTP_BAD_GATEWAY = 502;
	public const int HTTP_SERVICE_UNAVAILABLE = 503;
	public const int HTTP_GATEWAY_TIMEOUT = 504;
	public const int HTTP_VERSION_NOT_SUPPORTED = 505;
	public const int HTTP_VARIANT_ALSO_NEGOTIATES = 506;
	public const int HTTP_INSUFFICIENT_STORAGE = 507;
	public const int HTTP_LOOP_DETECTED = 508;
	public const int HTTP_NOT_EXTENDED = 510;
	public const int HTTP_NETWORK_AUTHENTICATION_REQUIRED = 511;
	protected string $content = '';
	protected int $statusCode = 200;
	protected array $headers = [];

	public function __construct(string $content = '', int $status = 200, array $headers = [])
	{
		$this->setContent($content);
		$this->setStatusCode($status);
		foreach ($headers as $name => $value) {
			$this->setHeader($name, $value);
		}
	}

	public function setContent(string $content): self
	{
		$this->content = $content;
		return $this;
	}

	public function setStatusCode(int $code): self
	{
		if ($code < 100 || $code >= 599) {
			throw new InvalidArgumentException("The HTTP status code \"$code\" is not valid.");
		}
		$this->statusCode = $code;
		return $this;
	}

	public function setHeader(string $name, string|array $value, bool $replace = true): self
	{
		$normalizedName = $this->normalizeHeaderName($name);
		if ($replace || !isset($this->headers[$normalizedName])) {
			$this->headers[$normalizedName] = [];
		}
		foreach ((array)$value as $v) {
			$this->headers[$normalizedName][] = (string)$v;
		}
		return $this;
	}

	public function addHeader(string $name, string|array $value): self
	{
		return $this->setHeader($name, $value, false);
	}

	public function json(mixed $data, int $status = 200, array $headers = [], int $options = 0): self
	{
		$this->setStatusCode($status);
		$this->setHeader('Content-Type', 'application/json', true);
		foreach ($headers as $name => $value) {
			$this->setHeader($name, $value);
		}
		try {
			$this->setContent(json_encode($data, JSON_THROW_ON_ERROR | $options));
		} catch (JsonException $e) {
			$this->setStatusCode(500);
			$this->setContent(json_encode(['error' => 'Failed to encode JSON response: ' . $e->getMessage()]));
		}
		return $this;
	}

	public function redirect(string $url, int $status = 302): self
	{
		$this->setStatusCode($status);
		$this->setHeader('Location', $url);
		$this->setContent('');
		return $this;
	}

	/**
	 * Sets headers to prevent the response from being cached.
	 */
	public function noCache(): self
	{
		$this->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
		$this->addHeader('Cache-Control', 'post-check=0, pre-check=0'); // For legacy IE
		$this->setHeader('Pragma', 'no-cache');
		$this->setHeader('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
		return $this;
	}

	/**
	 * Sets cache-related headers.
	 */
	public function setCache(array $options = []): self
	{
		if (empty($options)) return $this;

		$cacheControl = [];
		if (isset($options['etag'])) {
			$this->setHeader('ETag', $options['etag']);
		}
		if (isset($options['last_modified'])) {
			$this->setLastModified($options['last_modified']);
		}
		if (isset($options['max_age'])) {
			$cacheControl[] = 'max-age=' . $options['max_age'];
		}
		if (isset($options['s_maxage'])) {
			$cacheControl[] = 's-maxage=' . $options['s_maxage'];
		}
		if ($options['web'] ?? false) {
			$cacheControl[] = 'web';
		}
		if ($options['private'] ?? false) {
			$cacheControl[] = 'private';
		}

		if (!empty($cacheControl)) {
			$this->setHeader('Cache-Control', implode(', ', $cacheControl));
		}

		return $this;
	}

	public function setLastModified($date): self
	{
		if ($date instanceof \DateTimeInterface) {
			$utcDate = \DateTimeImmutable::createFromInterface($date)->setTimezone(new DateTimeZone('UTC'));
			$this->setHeader('Last-Modified', $utcDate->format('D, d M Y H:i:s') . ' GMT');
		} elseif (is_string($date)) {
			$this->setHeader('Last-Modified', $date);
		}
		return $this;
	}

	private function normalizeHeaderName(string $name): string
	{
		$name = str_replace('_', '-', strtolower($name));
		return implode('-', array_map('ucfirst', explode('-', $name)));
	}

	/**
	 * Converts this custom Response to a PSR-7 ResponseInterface.
	 *
	 * @param Psr17StreamFactoryInterface $psr17StreamFactory PSR-17 Stream Factory.
	 * @return Psr7ResponseInterface
	 */
	public function toPsr7Response(
		Psr17StreamFactoryInterface $psr17StreamFactory
	): Psr7ResponseInterface {
		$psr7Response = new \Strux\Component\Http\Psr7\Response($this->statusCode, $this->headers);
		$bodyStream = $psr17StreamFactory->createStream($this->content);
		return $psr7Response->withBody($bodyStream);
	}
}
