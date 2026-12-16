<?php

declare(strict_types=1);

namespace App\Tests\ApiResource;

use App\ApiResource\Article;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @phpstan-type ArticleDto array{
 *     author: array{username: mixed},
 *     favorited: mixed,
 *     tagList: mixed
 * }
 */
class ArticleTest extends ApiResourceTestCase
{
    protected static function assertMatchesArticleJsonSchema(string $operationName): void
    {
        static::assertMatchesApiResourceJsonSchema(Article::class, 'article_' . $operationName);
    }

    /**
     * @param string $method
     * @param string $api
     * @param string $query
     * @param mixed[] $data
     * @param string $token
     * @return mixed[]
     */
    protected static function requestArticles(
        string $method,
        string $api = '',
        string $query = '',
        array $data = [],
        string $token = ''
    ): array {
        $articleData = [];
        if (!empty($data)) {
            $articleData['article'] = $data;
        }
        $articleApi = 'articles';
        if (!empty($api)) {
            $articleApi .= '/' . $api;
        }
        if (!empty($query)) {
            $articleApi .= '?' . $query;
        }
        /** @var mixed[][] */
        $result = static::requestApi($method, $articleApi, $articleData, $token);
        return $result['article'] ?? array_filter([
            $result['articlesCount'] ?? null,
            $result['articles'] ?? null,
        ]);
    }

    private static function assertFavorited(string $token, string $slug, bool $expected): void
    {
        $article = static::requestArticles('GET', $slug, token: $token);

        static::assertMatchesArticleJsonSchema('get');

        static::assertEquals($slug, $article['slug']);
        static::assertEquals($expected, $article['favorited']);
    }

    public function testGet(): void
    {
        $slug = 'article-1';

        /** @var string[][] */
        $article = $this->requestArticles('GET', $slug);

        $this->assertMatchesArticleJsonSchema('get');

        $this->assertEquals($slug, $article['slug']);
        $this->assertEquals('Article 1', $article['title']);
        $this->assertEquals('Description 1', $article['description']);
        $this->assertEquals('Body 1', $article['body']);
        $this->assertEquals(['tag1'], $article['tagList']);
        $this->assertEquals(false, $article['favorited']);
        $this->assertEquals(8, $article['favoritesCount']);
        $this->assertEquals('user1', $article['author']['username']);
    }

    public function testCreate(): void
    {
        $token = $this->getToken('user1@app.test', 'pswd1');

        $title = 'Test';
        $description = 'Test Description';
        $body = 'Test Body';
        $tagList = ['test'];

        /** @var string[][] */
        $article = $this->requestArticles('POST', token: $token, data: [
            'title' => $title,
            'description' => $description,
            'body' => $body,
            'tagList' => $tagList,
        ]);

        $this->assertMatchesArticleJsonSchema('create');

        $this->assertEquals('test', $article['slug']);
        $this->assertEquals($title, $article['title']);
        $this->assertEquals($description, $article['description']);
        $this->assertEquals($body, $article['body']);
        $this->assertEquals($tagList, $article['tagList']);
        $this->assertEquals(false, $article['favorited']);
        $this->assertEquals(0, $article['favoritesCount']);
        $this->assertEquals('user1', $article['author']['username']);
    }

    public function testUpdate(): void
    {
        $token = $this->getToken('user1@app.test', 'pswd1');

        $title = 'Updated Article';
        $description = 'Updated Description';
        $body = 'Updated Body';
        $tagList = ['test'];

        $article = $this->requestArticles('PUT', 'article-1', token: $token, data: [
            'title' => $title,
            'description' => $description,
            'body' => $body,
            'tagList' => $tagList,
        ]);

        $this->assertMatchesArticleJsonSchema('update');

        $this->assertEquals('updated-article', $article['slug']);
        $this->assertEquals($title, $article['title']);
        $this->assertEquals($description, $article['description']);
        $this->assertEquals($body, $article['body']);
        $this->assertEquals($tagList, $article['tagList']);
        $this->assertEquals(false, $article['favorited']);
        $this->assertEquals(8, $article['favoritesCount']);
    }

    public function testDelete(): void
    {
        $token = $this->getToken('user1@app.test', 'pswd1');

        $this->requestArticles('DELETE', 'article-1', token: $token);
    }

    public function testFavorite(): void
    {
        $slug = 'article-2';

        $token = $this->getToken('user1@app.test', 'pswd1');

        $this->assertFavorited($token, $slug, false);

        $article = $this->requestArticles('POST', $slug . '/favorite', token: $token);

        $this->assertMatchesArticleJsonSchema('favorite');

        $this->assertEquals($slug, $article['slug']);
        $this->assertEquals(1, $article['favoritesCount']);
        $this->assertEquals(true, $article['favorited']);
    }

    public function testUnfavorite(): void
    {
        $slug = 'article-1';

        $token = $this->getToken('user2@app.test', 'pswd2');

        $this->assertFavorited($token, $slug, true);

        $article = $this->requestArticles('DELETE', $slug . '/favorite', token: $token);

        $this->assertMatchesArticleJsonSchema('unfavorite');

        $this->assertEquals($slug, $article['slug']);
        $this->assertEquals(7, $article['favoritesCount']);
        $this->assertEquals(false, $article['favorited']);
    }

    public function testFeed(): void
    {
        $token = $this->getToken('user2@app.test', 'pswd2');

        /** @var string[][] $articles */
        [$count, $articles] = $this->requestArticles('GET', 'feed', token: $token);

        $this->assertMatchesArticleJsonSchema('feed');

        $this->assertEquals(1, $count);
        $this->assertCount(1, $articles);

        /** @var string[][] */
        $article = $articles[0];
        $this->assertEquals('article-1', $article['slug']);
        $this->assertEquals('Article 1', $article['title']);
        $this->assertEquals('Description 1', $article['description']);
        $this->assertEquals('Body 1', $article['body']);
        $this->assertEquals(['tag1'], $article['tagList']);
        $this->assertEquals(true, $article['favorited']);
        $this->assertEquals(8, $article['favoritesCount']);
        $this->assertEquals('user1', $article['author']['username']);
        $this->assertEquals(true, $article['author']['following']);
    }

    /**
     * @return array<int, array{
     *     0: string,
     *     1: \Closure(int, ArticleDto[]): void,
     *     2?: \Closure(): string
     * }>
     */
    public static function listDataProvider(): array
    {
        $limit = 1;
        $author = 'user1';
        $tag = 'tag1';
        return [[
            '',
            static function (int $count, array $articles): void {
                /** @var ArticleDto[] $articles */
                static::assertEquals(9, $count);
                static::assertCount(9, $articles);
            }
        ], [
            'limit=' . $limit,
            static function (int $count, array $articles) use ($limit): void {
                /** @var ArticleDto[] $articles */
                static::assertEquals(9, $count);
                static::assertCount($limit, $articles);
            }
        ], [
            'author=' . $author,
            static function (int $count, array $articles) use ($author): void {
                /** @var ArticleDto[] $articles */
                static::assertEquals(1, $count);
                static::assertCount(1, $articles);
                static::assertEquals($author, $articles[0]['author']['username']);
            }
        ], [
            'favorited=user2',
            static function (int $count, array $articles): void {
                /** @var ArticleDto[] $articles */
                static::assertEquals(1, $count);
                static::assertCount(1, $articles);
                static::assertEquals(true, $articles[0]['favorited']);
            },
            fn () => static::getToken('user2@app.test', 'pswd2')
        ], [
            'tag=' . $tag,
            static function (int $count, array $articles) use ($tag): void {
                /** @var ArticleDto[] $articles */
                static::assertEquals(1, $count);
                static::assertCount(1, $articles);
                static::assertEquals([$tag], $articles[0]['tagList']);
            }
        ], [
            'author=' . $author . '&favorited=user2&tag=' . $tag . '&limit=' . $limit,
            static function (int $count, array $articles) use ($author, $tag, $limit): void {
                /** @var ArticleDto[] $articles */
                static::assertEquals(1, $count);
                static::assertCount($limit, $articles);
                static::assertEquals($author, $articles[0]['author']['username']);
                static::assertEquals(true, $articles[0]['favorited']);
                static::assertEquals([$tag], $articles[0]['tagList']);
            },
            fn () => static::getToken('user2@app.test', 'pswd2')
        ]];
    }

    /**
     * @param \Closure(int, ArticleDto[]): void $assertFunc
     * @param \Closure(): string|null $tokenProvider
     */
    #[DataProvider('listDataProvider')]
    public function testList(
        string $query,
        \Closure $assertFunc,
        ?\Closure $tokenProvider = null,
    ): void {
        /** @var string */
        $token = $tokenProvider !== null ? call_user_func($tokenProvider) : '';

        /** @var int $count */
        /** @var ArticleDto[] $articles */
        [$count, $articles] = $this->requestArticles(
            'GET',
            query: $query,
            token: $token,
        );

        $this->assertMatchesArticleJsonSchema('list');

        $assertFunc($count, $articles);
    }
}
