<?php

namespace App\Controller\Admin;

use App\Entity\Job;
use App\Entity\JobLog;
use App\Entity\ResultFile;
use App\Repository\JobRepository;
use App\Repository\JobLogRepository;
use App\Repository\ResultFileRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private JobRepository $jobRepository,
        private JobLogRepository $jobLogRepository,
        private ResultFileRepository $resultFileRepository
    ) {
    }

    public function index(): Response
    {
        // Récupérer les statistiques pour le dashboard
        $totalJobs = $this->jobRepository->count([]);
        $activeJobs = $this->jobRepository->count(['isActive' => true]);
        $totalLogs = $this->jobLogRepository->count([]);
        $totalFiles = $this->resultFileRepository->count([]);
        
        return $this->render('admin/dashboard.html.twig', [
            'total_jobs' => $totalJobs,
            'active_jobs' => $activeJobs,
            'total_logs' => $totalLogs,
            'total_files' => $totalFiles,
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('MonitoringJobs');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        
        yield MenuItem::section('Gestion des Jobs');
        yield MenuItem::linkToCrud('Jobs', 'fas fa-cogs', Job::class);
        yield MenuItem::linkToCrud('Logs des Jobs', 'fas fa-list', JobLog::class);
        yield MenuItem::linkToCrud('Fichiers Résultats', 'fas fa-file', ResultFile::class);
    }

    public function configureAssets(): Assets
    {
        return Assets::new()
            ->addCssFile('styles/app.css');
    }
}
