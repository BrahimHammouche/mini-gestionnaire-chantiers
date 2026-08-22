<?php

namespace App\Controller;

use App\Entity\Chantier;
use App\Repository\ChantierRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ChantierController extends AbstractController
{
    #[Route('/', name: 'chantier_index', methods: ['GET'])]
    public function index(ChantierRepository $chantierRepository): Response
    {
        return $this->render('chantier/index.html.twig', [
            'chantiers' => $chantierRepository->findAllWithEquipements(),
        ]);
    }

    /**
     * Endpoint AJAX : fait passer un chantier au statut "Terminé".
     * Répond en JSON, jamais en HTML, pour rester consommable par fetch().
     */
    #[Route('/chantier/{id}/terminer', name: 'chantier_terminer', methods: ['POST'])]
    public function terminer(int $id, Request $request, ChantierRepository $chantierRepository, EntityManagerInterface $em): JsonResponse
    {
        // Petite protection basique contre les appels non-AJAX / CSRF grossier.
        if (!$request->isXmlHttpRequest()) {
            return $this->json([
                'success' => false,
                'message' => 'Requête invalide : cet endpoint attend un appel AJAX.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $chantier = $chantierRepository->find($id);

        if (!$chantier instanceof Chantier) {
            return $this->json([
                'success' => false,
                'message' => 'Chantier introuvable (id invalide ou déjà supprimé).',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($chantier->getStatut() === Chantier::STATUT_TERMINE) {
            return $this->json([
                'success' => true,
                'id' => $chantier->getId(),
                'statut' => $chantier->getStatut(),
                'statutLabel' => $chantier->getStatutLabel(),
                'message' => 'Ce chantier était déjà marqué comme terminé.',
            ]);
        }

        try {
            $chantier->setStatut(Chantier::STATUT_TERMINE);
            $em->flush();
        } catch (\Throwable $e) {
            // On ne laisse jamais fuiter la stack trace au client.
            return $this->json([
                'success' => false,
                'message' => 'Une erreur serveur est survenue lors de la mise à jour du statut.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->json([
            'success' => true,
            'id' => $chantier->getId(),
            'statut' => $chantier->getStatut(),
            'statutLabel' => $chantier->getStatutLabel(),
            'message' => sprintf('Le chantier "%s" a été marqué comme terminé.', $chantier->getNom()),
        ]);
    }
}
