<?php

namespace App\Controller;

use App\Repository\CentreGestionRepository;
use App\Repository\MissionRepository;
use App\Repository\RapportMissionRepository;
use App\Repository\RotationRepository;
use App\Repository\UGFRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CarteController extends AbstractController
{
    #[Route('/carte', name: 'app_carte', methods: ['GET'])]
    public function index(
        MissionRepository $missionRepo,
        RotationRepository $rotationRepo,
        RapportMissionRepository $rapportRepo,
        CentreGestionRepository $centreRepo,
        UGFRepository $ugfRepo,
    ): Response {
        $rapports = $rapportRepo->createQueryBuilder('r')
            ->leftJoin('r.pointsGps', 'p')
            ->leftJoin('r.mission', 'm')
            ->leftJoin('r.rotation', 'rot')
            ->addSelect('p', 'm', 'rot')
            ->getQuery()
            ->getResult();

        // Build GPS JSON for Leaflet
        $gpsData = [];
        foreach ($rapports as $rapport) {
            foreach ($rapport->getPointsGps() as $point) {
                $gpsData[] = [
                    'id'          => $point->getId(),
                    'rapportId'   => $rapport->getId(),
                    'lat'         => $point->getLatitude(),
                    'lng'         => $point->getLongitude(),
                    'description' => $point->getDescription(),
                    'nature'      => $point->getNature(),
                    'typeConstat' => $rapport->getTypeConstat(),
                    'typeLabel'   => $rapport->getTypeConstatLabel(),
                    'typeColor'   => $rapport->getTypeConstatColor(),
                    'date'        => $rapport->getDateRapport()?->format('d/m/Y'),
                    'redacteur'   => $rapport->getRedacteur(),
                    'mission'     => $rapport->getMission()?->getNom(),
                ];
            }
        }

        return $this->render('carte/index.html.twig', [
            'missions'   => $missionRepo->findAll(),
            'rotations'  => $rotationRepo->findAll(),
            'rapports'   => $rapports,
            'centres'    => $centreRepo->findAll(),
            'ugfs'       => $ugfRepo->findAll(),
            'gpsJson'    => json_encode($gpsData),
        ]);
    }
}
