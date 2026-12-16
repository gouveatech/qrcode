<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode;

/**
 * Fluent, immutable alternative to {@see QrCodeOptions}: every setter returns a new builder.
 */
final class QrCodeBuilder
{
    private function __construct(private readonly QrCodeOptions $options)
    {
    }

    public static function create(?QrCodeOptions $options = null): self
    {
        return new self($options ?? new QrCodeOptions());
    }

    public function errorCorrection(ErrorCorrectionLevel $level): self
    {
        $o = $this->options;

        return new self(new QrCodeOptions($level, $o->version, $o->mask, $o->mode, $o->eci));
    }

    public function version(?int $version): self
    {
        $o = $this->options;

        return new self(new QrCodeOptions($o->errorCorrection, $version, $o->mask, $o->mode, $o->eci));
    }

    public function mask(?int $mask): self
    {
        $o = $this->options;

        return new self(new QrCodeOptions($o->errorCorrection, $o->version, $mask, $o->mode, $o->eci));
    }

    public function mode(?EncodingMode $mode): self
    {
        $o = $this->options;

        return new self(new QrCodeOptions($o->errorCorrection, $o->version, $o->mask, $mode, $o->eci));
    }

    public function eci(EciMode $eci): self
    {
        $o = $this->options;

        return new self(new QrCodeOptions($o->errorCorrection, $o->version, $o->mask, $o->mode, $eci));
    }

    public function options(): QrCodeOptions
    {
        return $this->options;
    }

    public function encode(#[\SensitiveParameter] string $data): QrCode
    {
        return QrCode::encode($data, $this->options);
    }
}
