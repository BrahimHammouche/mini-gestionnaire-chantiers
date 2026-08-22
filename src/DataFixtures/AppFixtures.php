<?php

namespace App\DataFixtures;

use App\Entity\Chantier;
use App\Entity\Equipement;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // --- Équipements ---
        $echafaudage = (new Equipement())->setNom('Échafaudage 10m')->setQuantite(4);
        $betonniere = (new Equipement())->setNom('Bétonnière')->setQuantite(2);
        $groupeElectrogene = (new Equipement())->setNom('Groupe électrogène')->setQuantite(3);
        $niveauLaser = (new Equipement())->setNom('Niveau laser')->setQuantite(5);
        $compresseur = (new Equipement())->setNom('Compresseur d\'air')->setQuantite(2);

        $equipements = [$echafaudage, $betonniere, $groupeElectrogene, $niveauLaser, $compresseur];
        foreach ($equipements as $equipement) {
            $manager->persist($equipement);
        }

        // --- Chantiers ---
        $chantier1 = (new Chantier())
            ->setNom('Rénovation Façade')
            ->setAdresse('12 rue des Lilas, 75011 Paris')
            ->setDateDebut(new \DateTimeImmutable('2026-06-01'))
            ->setStatut(Chantier::STATUT_EN_COURS);
        $chantier1->addEquipement($echafaudage);
        $chantier1->addEquipement($compresseur);

        $chantier2 = (new Chantier())
            ->setNom('Construction Garage')
            ->setAdresse('4 allée des Tilleuls, 69003 Lyon')
            ->setDateDebut(new \DateTimeImmutable('2026-07-15'))
            ->setStatut(Chantier::STATUT_EN_ATTENTE);
        $chantier2->addEquipement($betonniere);
        $chantier2->addEquipement($niveauLaser);
        $chantier2->addEquipement($groupeElectrogene);

        $chantier3 = (new Chantier())
            ->setNom('Extension Maison Individuelle')
            ->setAdresse('8 impasse des Chênes, 33000 Bordeaux')
            ->setDateDebut(new \DateTimeImmutable('2026-03-10'))
            ->setStatut(Chantier::STATUT_TERMINE);
        $chantier3->addEquipement($niveauLaser);

        foreach ([$chantier1, $chantier2, $chantier3] as $chantier) {
            $manager->persist($chantier);
        }

        $manager->flush();
    }
}
