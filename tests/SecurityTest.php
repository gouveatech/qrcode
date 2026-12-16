<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Tests;

use GouveaTech\QrCode\EciMode;
use GouveaTech\QrCode\EncodingMode;
use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\Exception\CapacityExceededException;
use GouveaTech\QrCode\Exception\QrCodeException;
use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrCodeOptions;
use PHPUnit\Framework\TestCase;

/**
 * Resource limits, privacy of messages and the absence of side effects.
 */
final class SecurityTest extends TestCase
{
    public function testOversizedInputIsRefusedBeforeItIsProcessed(): void
    {
        $data = str_repeat('a', 10_000_000);
        $started = hrtime(true);
        try {
            QrCode::encode($data);
            self::fail('Expected a refusal.');
        } catch (CapacityExceededException) {
            self::assertLessThan(100, (hrtime(true) - $started) / 1e6);
        }
    }

    public function testExceptionMessagesNeverContainTheData(): void
    {
        $secret = 'SECRET-token-9f8e7d';
        $attempts = [
            [str_repeat($secret, 200), new QrCodeOptions()],
            [$secret, new QrCodeOptions(mode: EncodingMode::Numeric)],
            [$secret, new QrCodeOptions(mode: EncodingMode::Alphanumeric)],
            [str_repeat($secret, 5), new QrCodeOptions(version: 1)],
            [$secret . "\xFF", new QrCodeOptions(eci: EciMode::Utf8)],
        ];
        foreach ($attempts as [$data, $options]) {
            try {
                QrCode::encode($data, $options);
                self::fail('Expected a refusal.');
            } catch (QrCodeException $exception) {
                self::assertStringNotContainsStringIgnoringCase('secret', $exception->getMessage());
                self::assertStringNotContainsString('9f8e', $exception->getMessage());
            }
        }
    }

    public function testTheSymbolObjectDoesNotKeepTheData(): void
    {
        $qr = QrCode::encode('unmistakable-content');

        self::assertStringNotContainsString('unmistakable', serialize($qr));
    }

    public function testSourceHasNoInputOutputNetworkOrProcessCalls(): void
    {
        $forbidden = '/\b(?:fopen|fsockopen|file_get_contents|file_put_contents|fwrite|stream_socket\w*|curl_\w+|exec|shell_exec|system|passthru|proc_open|popen|eval|unserialize|error_log|syslog|mail|header|setlocale|getenv|mb_\w+|iconv|ctype_\w+|imagecreate\w*)\s*\(/i';
        $files = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(\dirname(__DIR__) . '/src', \FilesystemIterator::SKIP_DOTS)) as $file) {
            \assert($file instanceof \SplFileInfo);
            $code = '';
            foreach (\PhpToken::tokenize((string) file_get_contents($file->getPathname())) as $token) {
                $code .= $token->is([T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING]) ? ' ' : $token->text;
            }
            self::assertSame(0, preg_match($forbidden, $code), $file->getPathname());
            self::assertStringNotContainsString('static $', $code, $file->getPathname());
            $files++;
        }
        self::assertGreaterThan(20, $files);
    }

    public function testEncodingWritesNoOutputAndUsesBoundedMemory(): void
    {
        ob_start();
        $before = memory_get_usage();
        $png = QrCode::encode(str_repeat('a', 2953), new QrCodeOptions(ErrorCorrectionLevel::Low))->toPng();
        $used = memory_get_peak_usage() - $before;
        self::assertSame('', ob_get_clean());
        self::assertNotSame('', $png);
        self::assertLessThan(64 * 1024 * 1024, $used);
    }
}
