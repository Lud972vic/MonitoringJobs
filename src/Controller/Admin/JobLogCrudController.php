<?php

namespace App\Controller\Admin;

use App\Entity\JobLog;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class JobLogCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return JobLog::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            AssociationField::new('job', 'Job'),
            ChoiceField::new('status', 'Statut')->setChoices([
                'En attente' => 'pending',
                'En cours' => 'running',
                'Terminé' => 'completed',
                'Échoué' => 'failed',
                'Annulé' => 'cancelled'
            ]),
            DateTimeField::new('startedAt', 'Démarré le'),
            DateTimeField::new('finishedAt', 'Terminé le'),
            IntegerField::new('exitCode', 'Code de sortie'),
            TextareaField::new('output', 'Sortie')->hideOnIndex(),
            TextareaField::new('errorOutput', 'Erreurs')->hideOnIndex(),
            TextField::new('executedCommand', 'Commande exécutée')->hideOnIndex(),
        ];
    }
}
