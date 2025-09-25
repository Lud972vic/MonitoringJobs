<?php

namespace App\Controller\Admin;

use App\Entity\ResultFile;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class ResultFileCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ResultFile::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            AssociationField::new('job', 'Job'),
            TextField::new('filename', 'Nom du fichier'),
            TextField::new('filepath', 'Chemin du fichier'),
            IntegerField::new('filesize', 'Taille (octets)')->hideOnForm(),
            TextField::new('mimetype', 'Type MIME')->hideOnForm(),
            DateTimeField::new('createdAt', 'Créé le')->hideOnForm(),
        ];
    }
}
