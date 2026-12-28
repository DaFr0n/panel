<?php

namespace App\Services\Helpers;

use App\Models\Traits\HasIcon;
use Exception;

/**
 * Checks icons that are uploaded or downloaded from a link before they are stored.
 */
class IconFetcher
{
    /** The largest icon that is downloaded from a link, the same as an uploaded one. */
    public const MAX_ICON_BYTES = 256 * 1024;

    public function __construct(private readonly ExternalUrlFetcher $fetcher) {}

    /**
     * @throws Exception when the link may not be requested
     */
    public function validateUrl(string $url): void
    {
        throw_unless(in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true), new Exception(trans('admin/egg.import.invalid_url')));

        throw_unless(filter_var($url, FILTER_VALIDATE_URL), new Exception(trans('admin/egg.import.invalid_url')));

        throw_unless($this->fetcher->isPublicUrl($url), new Exception(trans('admin/egg.import.no_local_ip')));
    }

    /**
     * Downloads the icon a link points at.
     *
     * @param  string[]|null  $mimeTypes  the formats to accept, all supported ones by default
     * @return array{extension: string, content: string}
     *
     * @throws Exception when the link does not give a usable icon
     */
    public function fromUrl(string $url, ?array $mimeTypes = null): array
    {
        $this->validateUrl($url);

        // One byte past the limit tells an icon that is too large from one that fits.
        $content = $this->fetcher->fetch($url, self::MAX_ICON_BYTES + 1, deadline: 5);

        throw_if($content === null || strlen($content) > self::MAX_ICON_BYTES, new Exception(trans('admin/egg.import.invalid_url')));

        // Icons are public, so only store what is an image, with the extension of
        // the format it is in rather than the one the link names.
        $extension = $this->detectExtension($content, $mimeTypes);

        throw_if($extension === null, new Exception(trans('admin/egg.import.invalid_url')));

        return ['extension' => $extension, 'content' => $content];
    }

    /**
     * The extension of an image in one of the allowed icon formats, or null when
     * the content is not one.
     *
     * @param  string[]|null  $mimeTypes  the formats to accept, all supported ones by default
     */
    public function detectExtension(string $content, ?array $mimeTypes = null): ?string
    {
        $info = @getimagesizefromstring($content);
        $mime = is_array($info) ? $info['mime'] : null;
        if (!is_string($mime) || !in_array($mime, $mimeTypes ?? array_values(HasIcon::$iconFormats), true)) {
            return null;
        }

        $extension = array_search($mime, HasIcon::$iconFormats, true);

        return is_string($extension) ? $extension : null;
    }
}
