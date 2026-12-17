<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/DataStore.php';

class PortfolioController extends BaseController
{
    public function index(): void
    {
        $profile       = DataStore::getProfile();
        $allProjects   = DataStore::getProjects();
        $projects      = array_values(array_filter($allProjects, fn($p) => $p['pinned'] ?? false));
        $totalProjects = count($allProjects);
        $posts         = DataStore::getPosts();
        $data = compact('profile', 'projects', 'totalProjects', 'posts');

        $this->render('layout/header', $data);
        $this->render('pages/home',    $data);
        $this->render('layout/footer', $data);
    }

    public function projects(): void
    {
        $profile  = DataStore::getProfile();
        $projects = DataStore::getProjects();
        $data = compact('profile', 'projects');

        $this->render('layout/header', $data);
        $this->render('pages/projects', $data);
        $this->render('layout/footer', $data);
    }

    public function cv(): void
    {
        $profile = DataStore::getProfile();
        $this->render('layout/header', compact('profile'));
        $this->render('pages/cv',      compact('profile'));
        $this->render('layout/footer', []);
    }

    public function notFound(): void
    {
        $this->render('layout/header', []);
        $this->render('pages/404',     []);
        $this->render('layout/footer', []);
    }

}
