<?php

namespace App\Support;

use Generator;
use JsonException;
use RuntimeException;
use UnexpectedValueException;

class JsonArrayStreamReader
{
    private $stream;

    private string $buffer = '';

    private int $position = 0;

    private bool $eof = false;

    /**
     * Read a root JSON array or the "data" array from a root JSON object.
     *
     * @return Generator<int, array<string, mixed>>
     *
     * @throws JsonException
     */
    public function items(string $path): Generator
    {
        $this->stream = fopen($path, 'rb');

        if ($this->stream === false) {
            throw new RuntimeException('File JSON tidak dapat dibuka.');
        }

        $this->buffer = '';
        $this->position = 0;
        $this->eof = false;

        try {
            $root = $this->nextNonWhitespace();

            if ($root === '[') {
                yield from $this->readArrayItems();
            } elseif ($root === '{') {
                yield from $this->readObjectItems();
            } else {
                throw new UnexpectedValueException('JSON harus berupa array atau object dengan properti data.');
            }

            if ($this->nextNonWhitespace() !== null) {
                throw new UnexpectedValueException('Terdapat data tambahan setelah JSON utama.');
            }
        } finally {
            fclose($this->stream);
        }
    }

    /**
     * @return Generator<int, array<string, mixed>>
     */
    private function readArrayItems(): Generator
    {
        $next = $this->nextNonWhitespace();

        if ($next === ']') {
            return;
        }

        while (true) {
            if ($next !== '{') {
                throw new UnexpectedValueException('Setiap baris data JSON harus berupa object.');
            }

            $itemJson = $this->readJsonValue($next, true);
            $item = json_decode($itemJson, true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($item)) {
                throw new UnexpectedValueException('Format salah satu baris data JSON tidak valid.');
            }

            yield $item;

            $delimiter = $this->nextNonWhitespace();

            if ($delimiter === ']') {
                return;
            }

            if ($delimiter !== ',') {
                throw new UnexpectedValueException('Pemisah antar data JSON tidak valid.');
            }

            $next = $this->nextNonWhitespace();

            if ($next === ']' || $next === null) {
                throw new UnexpectedValueException('Array data JSON tidak ditutup dengan benar.');
            }
        }
    }

    /**
     * @return Generator<int, array<string, mixed>>
     */
    private function readObjectItems(): Generator
    {
        $hasData = false;
        $keyStart = $this->nextNonWhitespace();

        if ($keyStart === '}') {
            throw new UnexpectedValueException('Object JSON tidak memiliki data barang.');
        }

        while (true) {
            if ($keyStart !== '"') {
                throw new UnexpectedValueException('Nama properti pada object JSON tidak valid.');
            }

            $key = $this->readString();
            $this->expect(':');
            $valueStart = $this->nextNonWhitespace();

            if ($key === 'data') {
                if ($valueStart !== '[') {
                    throw new UnexpectedValueException('Properti data JSON harus berupa array.');
                }

                $hasData = true;
                yield from $this->readArrayItems();
            } else {
                $this->readJsonValue($valueStart, false);
            }

            $delimiter = $this->nextNonWhitespace();

            if ($delimiter === '}') {
                break;
            }

            if ($delimiter !== ',') {
                throw new UnexpectedValueException('Pemisah properti JSON tidak valid.');
            }

            $keyStart = $this->nextNonWhitespace();

            if ($keyStart === '}' || $keyStart === null) {
                throw new UnexpectedValueException('Object JSON tidak ditutup dengan benar.');
            }
        }

        if (! $hasData) {
            throw new UnexpectedValueException('Object JSON tidak memiliki array data.');
        }
    }

    private function readString(): string
    {
        $value = $this->readJsonValue('"', true);
        $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);

        if (! is_string($decoded)) {
            throw new UnexpectedValueException('Nilai string JSON tidak valid.');
        }

        return $decoded;
    }

    private function readJsonValue(string $first, bool $capture): string
    {
        $value = $capture ? $first : '';

        if ($first === '{' || $first === '[') {
            $closers = [$first === '{' ? '}' : ']'];
            $insideString = false;
            $escaped = false;

            while ($closers !== []) {
                $char = $this->readChar();

                if ($char === null) {
                    throw new UnexpectedValueException('Nilai JSON tidak ditutup dengan benar.');
                }

                if ($capture) {
                    $value .= $char;
                }

                if ($insideString) {
                    if ($escaped) {
                        $escaped = false;
                    } elseif ($char === '\\') {
                        $escaped = true;
                    } elseif ($char === '"') {
                        $insideString = false;
                    }

                    continue;
                }

                if ($char === '"') {
                    $insideString = true;
                } elseif ($char === '{' || $char === '[') {
                    $closers[] = $char === '{' ? '}' : ']';
                } elseif ($char === '}' || $char === ']') {
                    if (array_pop($closers) !== $char) {
                        throw new UnexpectedValueException('Struktur object atau array JSON tidak valid.');
                    }
                }
            }

            return $value;
        }

        if ($first === '"') {
            $escaped = false;

            while (($char = $this->readChar()) !== null) {
                if ($capture) {
                    $value .= $char;
                }

                if ($escaped) {
                    $escaped = false;
                } elseif ($char === '\\') {
                    $escaped = true;
                } elseif ($char === '"') {
                    return $value;
                }
            }

            throw new UnexpectedValueException('String JSON tidak ditutup dengan benar.');
        }

        while (($char = $this->readChar()) !== null) {
            if ($char === ',' || $char === ']' || $char === '}') {
                $this->unreadChar();
                break;
            }

            $value .= $char;
        }

        $value = trim($value);

        if ($value === '') {
            throw new UnexpectedValueException('Nilai JSON tidak valid.');
        }

        json_decode($value, true, 512, JSON_THROW_ON_ERROR);

        return $value;
    }

    private function expect(string $expected): void
    {
        if ($this->nextNonWhitespace() !== $expected) {
            throw new UnexpectedValueException("JSON tidak memiliki pemisah {$expected} yang valid.");
        }
    }

    private function nextNonWhitespace(): ?string
    {
        while (($char = $this->readChar()) !== null) {
            if (! ctype_space($char)) {
                return $char;
            }
        }

        return null;
    }

    private function readChar(): ?string
    {
        if ($this->position >= strlen($this->buffer)) {
            if ($this->eof) {
                return null;
            }

            $buffer = fread($this->stream, 65536);
            $this->position = 0;

            if ($buffer === false) {
                throw new RuntimeException('Terjadi kesalahan saat membaca file JSON.');
            }

            $this->buffer = $buffer;

            if ($this->buffer === '') {
                $this->eof = true;

                return null;
            }
        }

        return $this->buffer[$this->position++];
    }

    private function unreadChar(): void
    {
        $this->position--;
    }
}
