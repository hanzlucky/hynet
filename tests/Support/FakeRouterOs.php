<?php

namespace Tests\Support;

use RouterOS\Interfaces\ClientInterface;
use RouterOS\Query;
use RouterOS\ResponseIterator;

/** Simulasi sederhana RouterOS API: menyimpan item per menu di memori. */
class FakeRouterOs implements ClientInterface
{
    public array $tables = [];

    private array $last = [];

    private int $seq = 1;

    public function getSocket() {}

    public function readAsIterator(array $options = []): ResponseIterator
    {
        throw new \LogicException('not used');
    }

    public function export(?string $arguments = null): string
    {
        return '';
    }

    public function query($endpoint, ?array $where = null, ?string $operations = null, ?string $tag = null): ClientInterface
    {
        $q = $endpoint instanceof Query ? $endpoint : new Query($endpoint);
        $path = $q->getEndpoint();
        $menu = substr($path, 0, strrpos($path, '/'));
        $cmd = substr($path, strrpos($path, '/') + 1);
        $attrs = [];
        foreach ($q->getAttributes() as $a) {
            if (str_starts_with($a, '=')) {
                [$k, $v] = explode('=', substr($a, 1), 2) + [1 => ''];
                $attrs[$k] = $v;
            }
        }
        $this->tables[$menu] ??= [];

        $this->last = match ($cmd) {
            'print' => array_values($this->tables[$menu]),
            'add' => (function () use ($menu, $attrs) {
                $id = '*'.$this->seq++;
                $this->tables[$menu][$id] = ['.id' => $id, 'disabled' => 'false'] + $attrs;

                return [];
            })(),
            'set' => (function () use ($menu, $attrs) {
                $id = $attrs['.id'];
                unset($attrs['.id']);
                if (isset($attrs['disabled'])) {
                    $attrs['disabled'] = $attrs['disabled'] === 'yes' ? 'true' : 'false';
                }
                $this->tables[$menu][$id] = array_merge($this->tables[$menu][$id], $attrs);

                return [];
            })(),
            'remove' => (function () use ($menu, $attrs) {
                unset($this->tables[$menu][$attrs['.id']]);

                return [];
            })(),
        };

        return $this;
    }

    public function read(bool $parse = true, array $options = [])
    {
        return $this->last;
    }

    public function items(string $menu): array
    {
        return array_values($this->tables[$menu] ?? []);
    }
}
