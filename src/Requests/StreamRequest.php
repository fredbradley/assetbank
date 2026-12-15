<?php

namespace FredBradley\AssetBank\Requests;

use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use Psr\Http\Message\StreamInterface;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Traits\Body\HasStreamBody;

/**
 * A PUT of a file's bytes as the request body, with Content-Type: application/octet-stream and, where Asset Bank needs
 * the file's name, Content-Disposition: attachment; filename=…. Asset Bank answers 200 OK with no body.
 *
 * The content can be a string, an open file handle or a PSR-7 stream; a stream is rewound before each attempt so a
 * retry sends the whole file again.
 */
abstract class StreamRequest extends AssetBankRequest implements HasBody
{
    use HasStreamBody;

    protected Method $method = Method::PUT;

    protected string $responseShape = self::NONE;

    protected bool $transfer = true;

    protected ?StreamInterface $content = null;

    protected ?string $filename = null;

    /**
     * Set the content and, where Asset Bank needs it, the file's name.
     *
     * @param  string|resource|StreamInterface|null  $content  The bytes, an open handle or a stream.
     * @param  string|null  $filename  The file's name, sent in Content-Disposition.
     *
     * @throws InvalidArgumentException When the content is none of these.
     */
    protected function setContent(mixed $content, ?string $filename = null): void
    {
        if ($content !== null && ! is_string($content) && ! is_resource($content) && ! $content instanceof StreamInterface) {
            throw new InvalidArgumentException('A file\'s content must be a string, an open file handle or a PSR-7 stream.');
        }

        $this->content = $content === null ? null : Utils::streamFor($content);
        $this->filename = $filename;
    }

    /**
     * The file's name, as it goes in Content-Disposition.
     */
    public function filename(): ?string
    {
        return $this->filename;
    }

    /**
     * Whether the content can be sent again: only when its stream can be rewound.
     */
    public function isRepeatable(): bool
    {
        return $this->content === null || $this->content->isSeekable();
    }

    /**
     * @return StreamInterface|null
     */
    protected function defaultBody(): mixed
    {
        if ($this->content !== null && $this->content->isSeekable()) {
            $this->content->rewind();
        }

        return $this->content;
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        $headers = ['Content-Type' => 'application/octet-stream'];

        if ($this->filename !== null && $this->filename !== '') {
            $headers['Content-Disposition'] = self::contentDisposition($this->filename);
        }

        return $headers;
    }

    /**
     * Content-Disposition for a file name: the name as Asset Bank's examples send it (attachment; filename=logo.jpg),
     * quoted when it needs to be, with an RFC 5987 filename* for a name that isn't plain ASCII.
     */
    public static function contentDisposition(string $filename): string
    {
        $filename = str_replace(["\r", "\n", '"', '\\', '/'], ['', '', '', '', '_'], $filename);
        $ascii = (string) preg_replace('/[^\x20-\x7E]/', '_', $filename);
        $value = preg_match('/^[A-Za-z0-9._-]+$/', $ascii) ? $ascii : '"'.$ascii.'"';

        if ($ascii !== $filename) {
            return 'attachment; filename='.$value."; filename*=UTF-8''".rawurlencode($filename);
        }

        return 'attachment; filename='.$value;
    }
}
