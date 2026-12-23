<?php

declare(strict_types=1);

if (!class_exists('WP_HTML_Tag_Processor')) {
    final class WP_HTML_Tag_Processor
    {
        private ?string $tagName = null;

        private string $tag = '';

        private string $updatedTag = '';

        private int $offset = 0;

        public function __construct(
            private readonly string $html,
        ) {
        }

        /**
         * @param array{tag_name?: string} $query
         */
        public function next_tag(array $query = []): bool
        {
            $tagName = strtolower((string) ($query['tag_name'] ?? ''));

            if ('' === $tagName) {
                return false;
            }

            if (1 !== preg_match('/<' . preg_quote($tagName, '/') . '\b[^>]*>/i', $this->html, $matches, PREG_OFFSET_CAPTURE, $this->offset + strlen($this->tag))) {
                return false;
            }

            $this->tagName = $tagName;
            [$this->tag, $this->offset] = $matches[0];
            $this->updatedTag = $this->tag;

            return true;
        }

        public function get_attribute(string $name): ?string
        {
            if ('' === $this->tag) {
                return null;
            }

            if (1 === preg_match('/\s' . preg_quote($name, '/') . '=(["\'])(.*?)\1/i', $this->tag, $matches)) {
                return html_entity_decode($matches[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }

            if (1 === preg_match('/\s' . preg_quote($name, '/') . '(?:\s|>|\/>)/i', $this->tag)) {
                return '';
            }

            return null;
        }

        public function set_attribute(string $name, string $value): void
        {
            if ('' === $this->updatedTag || null === $this->tagName) {
                return;
            }

            $this->remove_attribute($name);
            $attribute = sprintf(' %s="%s"', $name, $value);
            $this->updatedTag = preg_replace('/\s*\/?>$/', $attribute . '$0', $this->updatedTag) ?? $this->updatedTag;
        }

        public function remove_attribute(string $name): void
        {
            $this->updatedTag = preg_replace('/\s' . preg_quote($name, '/') . '(?:=(?:"[^"]*"|\'[^\']*\'|[^\s>]+))?/i', '', $this->updatedTag) ?? $this->updatedTag;
        }

        public function get_updated_html(): string
        {
            if ('' === $this->tag) {
                return $this->html;
            }

            return substr_replace($this->html, $this->updatedTag, $this->offset, strlen($this->tag));
        }
    }
}
