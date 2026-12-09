<?php

declare(strict_types=1);

namespace DiskQuotaTest\Support;

/** The Omeka API for users and sites, read by ID or by email/slug criteria as the real adapters do. */
class FakeApi extends \Omeka\Api\Manager
{
    /** @var array<string, array<int, object>> */
    private $resources = ['users' => [], 'sites' => []];

    public function addUser(int $id, string $email): self
    {
        $this->resources['users'][$id] = $this->representation(['id' => $id, 'email' => $email]);
        return $this;
    }

    public function addSite(int $id, string $slug): self
    {
        $this->resources['sites'][$id] = $this->representation(['id' => $id, 'slug' => $slug]);
        return $this;
    }

    public function search($resource, $params = [])
    {
        return $this->response(array_values($this->resources[$resource]));
    }

    public function read($resource, $id, $params = [])
    {
        foreach ($this->resources[$resource] as $representation) {
            $criteria = is_array($id) ? $id : ['id' => $id];
            foreach ($criteria as $field => $value) {
                if ($representation->$field() !== $value) {
                    continue 2;
                }
            }
            return $this->response($representation);
        }
        throw new \Omeka\Api\Exception\NotFoundException("{$resource} not found");
    }

    private function representation(array $fields): object
    {
        return new class ($fields) {
            private $fields;

            public function __construct(array $fields)
            {
                $this->fields = $fields;
            }

            public function __call($name, $arguments)
            {
                return $this->fields[$name];
            }
        };
    }

    private function response($content): object
    {
        return new class ($content) {
            private $content;

            public function __construct($content)
            {
                $this->content = $content;
            }

            public function getContent()
            {
                return $this->content;
            }
        };
    }
}
