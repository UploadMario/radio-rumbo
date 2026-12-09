<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\View;
use App\Helpers\SecurityHelper;
use App\Middleware\RoleMiddleware;
use App\Models\Role;
use App\Services\ImagePolicy;
use App\Services\MediaImageService;
use App\Services\NewsService;
use App\Services\SessionService;
use Throwable;

final class NewsController
{
    public function __construct(
        private ?SessionService $session = null,
        private ?NewsService $news = null
    ) {
    }

    /**
     * @param array<string, mixed> $mock
     */
    public function index(array $mock): void
    {
        $user = $this->requireUser();

        try {
            $items = $this->newsService()->allForAdmin();
            $error = null;
        } catch (Throwable) {
            $items = [];
            $error = 'No se pudo cargar la lista de noticias.';
        }

        View::render('layouts.admin', [
            'active' => 'noticias',
            'contentView' => 'news-index',
            'error' => $error,
            'flashSuccess' => $this->sessions()->flash('success'),
            'mock' => $mock,
            'newsItems' => $items,
            'pageTitle' => 'Radio Rumbo - Noticias',
            'user' => $user,
        ]);
    }

    /**
     * @param array<string, mixed> $mock
     */
    public function create(array $mock): void
    {
        $user = $this->requireUser();

        $this->renderForm($mock, $user, [
            'title' => '',
            'slug' => '',
            'summary' => '',
            'body' => '',
            'category' => '',
            'status' => 'draft',
            'published_at' => '',
            'image_path' => '',
            'image_alt' => '',
        ], [], '/admin/news/create/', 'Crear noticia');
    }

    /**
     * @param array<string, mixed> $mock
     * @param array<string, mixed> $input
     */
    public function store(array $mock, array $input): void
    {
        $user = $this->requireUser();
        $errors = $this->csrfErrors($input);

        if ($errors === []) {
            try {
                $upload = is_array($input['_image_upload'] ?? null) ? $input['_image_upload'] : null;
                $result = $this->newsService()->create($input, $user['id'], $upload);
                $ok = $result['ok'];
                $resultErrors = $result['errors'];
                $resultData = $result['data'];
            } catch (Throwable) {
                $ok = false;
                $resultErrors = ['_form' => 'No se pudo guardar la noticia.'];
                $resultData = $input;
            }

            if ($ok === true) {
                $this->sessions()->flash('success', 'Noticia creada correctamente.');
                $this->redirect('/admin/news/');
            }

            $errors = array_merge($errors, $resultErrors);
            $input = $resultData;
        }

        $this->renderForm($mock, $user, $input, $errors, '/admin/news/create/', 'Crear noticia');
    }

    /**
     * @param array<string, mixed> $mock
     */
    public function edit(array $mock, int $id): void
    {
        $user = $this->requireUser();
        $item = $this->findOrRedirect($id);

        $this->renderForm(
            $mock,
            $user,
            $item,
            [],
            '/admin/news/edit/?id=' . $id,
            'Editar noticia',
            '/admin/news/media/?id=' . $id
        );
    }

    /**
     * @param array<string, mixed> $mock
     * @param array<string, mixed> $input
     */
    public function update(array $mock, int $id, array $input): void
    {
        $user = $this->requireUser();
        $this->findOrRedirect($id);
        $errors = $this->csrfErrors($input);

        if ($errors === []) {
            try {
                $upload = is_array($input['_image_upload'] ?? null) ? $input['_image_upload'] : null;
                $result = $this->newsService()->update($id, $input, $user['id'], $upload);
                $ok = $result['ok'];
                $resultErrors = $result['errors'];
                $resultData = $result['data'];
            } catch (Throwable) {
                $ok = false;
                $resultErrors = ['_form' => 'No se pudo actualizar la noticia.'];
                $resultData = $input;
            }

            if ($ok === true) {
                $this->sessions()->flash('success', 'Noticia actualizada correctamente.');
                $this->redirect('/admin/news/');
            }

            $errors = array_merge($errors, $resultErrors);
            $input = $resultData;
        }

        $this->renderForm(
            $mock,
            $user,
            $input,
            $errors,
            '/admin/news/edit/?id=' . $id,
            'Editar noticia',
            '/admin/news/media/?id=' . $id
        );
    }

    public function media(int $id): void
    {
        $this->requireUser();
        $item = $this->newsService()->find($id);
        $reference = is_array($item) ? (string) ($item['image_path'] ?? '') : '';
        $file = (new MediaImageService())->resolvePrivateReference($reference, ImagePolicy::news());
        if ($file === null || !is_file($file)) {
            http_response_code(404);
            return;
        }

        $mime = function_exists('finfo_open')
            ? (new \finfo(FILEINFO_MIME_TYPE))->file($file)
            : false;
        if (!is_string($mime) || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            http_response_code(404);
            return;
        }

        $size = filesize($file);
        if ($size === false) {
            http_response_code(404);
            return;
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $size);
        header('Cache-Control: private, max-age=300');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function archive(array $input): void
    {
        $user = $this->requireUser();

        if ($this->csrfErrors($input) === []) {
            $id = (int) ($input['id'] ?? 0);

            if ($id > 0) {
                try {
                    $this->newsService()->archive($id, $user['id']);
                    $this->sessions()->flash('success', 'Noticia archivada correctamente.');
                } catch (Throwable) {
                    $this->sessions()->flash('success', 'No se pudo archivar la noticia.');
                }
            }
        }

        $this->redirect('/admin/news/');
    }

    /**
     * @return array{id:int,name:string,email:string,role:string}
     */
    private function requireUser(): array
    {
        $user = $this->sessions()->user();

        if ($user === null) {
            $this->redirect('/admin/login/');
        }

        if (!RoleMiddleware::can($user['role'], Role::PERMISSION_NEWS)) {
            http_response_code(403);
            exit;
        }

        return $user;
    }

    /**
     * @param array<string, mixed> $mock
     * @param array{id:int,name:string,email:string,role:string} $user
     * @param array<string, mixed> $old
     * @param array<string, string> $errors
     */
    private function renderForm(
        array $mock,
        array $user,
        array $old,
        array $errors,
        string $action,
        string $heading,
        ?string $imagePreviewUrl = null
    ): void {
        View::render('layouts.admin', [
            'active' => 'noticias',
            'action' => $action,
            'contentView' => 'news-form',
            'errors' => $errors,
            'heading' => $heading,
            'imagePreviewUrl' => $imagePreviewUrl,
            'mock' => $mock,
            'old' => $old,
            'pageTitle' => 'Radio Rumbo - ' . $heading,
            'user' => $user,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrRedirect(int $id): array
    {
        try {
            $item = $this->newsService()->find($id);
        } catch (Throwable) {
            $item = null;
        }

        if ($item === null) {
            $this->sessions()->flash('success', 'La noticia solicitada no está disponible.');
            $this->redirect('/admin/news/');
        }

        return $item;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    private function csrfErrors(array $input): array
    {
        $token = (string) ($input['_csrf_token'] ?? '');

        if (!SecurityHelper::verifyCsrfToken($token)) {
            return ['_form' => 'La sesión del formulario venció. Intenta nuevamente.'];
        }

        return [];
    }

    private function redirect(string $path): never
    {
        header('Location: ' . $path, true, 302);
        exit;
    }

    private function sessions(): SessionService
    {
        if (!$this->session instanceof SessionService) {
            $this->session = new SessionService();
        }

        return $this->session;
    }

    private function newsService(): NewsService
    {
        if (!$this->news instanceof NewsService) {
            $this->news = new NewsService();
        }

        return $this->news;
    }
}
