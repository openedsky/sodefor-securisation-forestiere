<?php

namespace App\Controller;

use App\Entity\DocumentMission;
use App\Entity\PointGPS;
use App\Entity\RapportMission;
use App\Repository\MissionRepository;
use App\Repository\RapportMissionRepository;
use App\Repository\RotationRepository;
use App\Service\AuditService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/rapports')]
class RapportMissionController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private AuditService $audit,
    ) {}

    #[Route('', name: 'app_rapports', methods: ['GET'])]
    public function index(
        Request $request,
        RapportMissionRepository $repo,
        MissionRepository $missionRepo,
        RotationRepository $rotationRepo,
    ): Response {
        $qb = $repo->createQueryBuilder('r')
            ->leftJoin('r.mission', 'm')
            ->leftJoin('r.rotation', 'rot')
            ->addSelect('m', 'rot')
            ->orderBy('r.dateRapport', 'DESC');

        if ($missionId = $request->query->getInt('mission')) {
            $qb->andWhere('m.id = :mid')->setParameter('mid', $missionId);
        }
        if ($rotationId = $request->query->getInt('rotation')) {
            $qb->andWhere('rot.id = :rid')->setParameter('rid', $rotationId);
        }
        if ($type = $request->query->get('type')) {
            $qb->andWhere('r.typeConstat = :type')->setParameter('type', $type);
        }

        return $this->render('rapport/index.html.twig', [
            'rapports'  => $qb->getQuery()->getResult(),
            'missions'  => $missionRepo->findAll(),
            'rotations' => $rotationRepo->findAll(),
            'types'     => RapportMission::TYPES,
            'filters'   => $request->query->all(),
        ]);
    }

    #[Route('/new', name: 'app_rapport_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        MissionRepository $missionRepo,
        RotationRepository $rotationRepo,
    ): Response {
        if ($request->isMethod('POST')) {
            $rapport = new RapportMission();

            $missionId = $request->request->getInt('mission');
            $mission = $missionRepo->find($missionId);
            if (!$mission) {
                $this->addFlash('error', 'Mission introuvable.');
                return $this->redirectToRoute('app_rapport_new');
            }
            $rapport->setMission($mission);

            $rotationId = $request->request->getInt('rotation');
            if ($rotationId) {
                $rotation = $rotationRepo->find($rotationId);
                if ($rotation) $rapport->setRotation($rotation);
            }

            $rapport->setRedacteur($request->request->get('redacteur', ''));
            $rapport->setTypeConstat($request->request->get('typeConstat', ''));
            $rapport->setDescription($request->request->get('description', ''));
            $rapport->setMesuresPrises($request->request->get('mesuresPrises'));
            $rapport->setCreatedBy($this->getUser()?->getUserIdentifier());

            $dateStr = $request->request->get('dateRapport');
            if ($dateStr) {
                $rapport->setDateRapport(new \DateTime($dateStr));
            }

            // GPS points from form
            $lats  = $request->request->all('lat');
            $lngs  = $request->request->all('lng');
            $descs = $request->request->all('gps_desc');
            $natures = $request->request->all('gps_nature');

            foreach ($lats as $i => $lat) {
                if ($lat === '' || ($lngs[$i] ?? '') === '') continue;
                $pt = new PointGPS();
                $pt->setLatitude((float)$lat)
                   ->setLongitude((float)($lngs[$i]))
                   ->setDescription($descs[$i] ?? null)
                   ->setNature($natures[$i] ?? null);
                $rapport->addPointGps($pt);
            }

            $this->em->persist($rapport);
            $this->em->flush();

            $this->audit->logCreate($rapport, 'Rapport #' . $rapport->getId());
            $this->addFlash('success', 'Rapport créé avec succès.');
            return $this->redirectToRoute('app_rapport_show', ['id' => $rapport->getId()]);
        }

        return $this->render('rapport/form.html.twig', [
            'rapport'   => null,
            'missions'  => $missionRepo->findAll(),
            'rotations' => $rotationRepo->findAll(),
            'types'     => RapportMission::TYPES,
        ]);
    }

    #[Route('/{id}', name: 'app_rapport_show', methods: ['GET'])]
    public function show(RapportMission $rapport): Response
    {
        return $this->render('rapport/show.html.twig', [
            'rapport' => $rapport,
        ]);
    }

    #[Route('/{id}/upload', name: 'app_rapport_upload', methods: ['POST'])]
    public function upload(
        RapportMission $rapport,
        Request $request,
        SluggerInterface $slugger,
    ): Response {
        $files = $request->files->get('documents', []);
        if (!is_array($files)) $files = [$files];

        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/rapports';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $count = 0;
        foreach ($files as $file) {
            if (!$file) continue;
            $original = $file->getClientOriginalName();
            $safe = $slugger->slug(pathinfo($original, PATHINFO_FILENAME));
            $newFilename = $safe . '-' . uniqid() . '.' . $file->guessExtension();

            try {
                $file->move($uploadDir, $newFilename);
            } catch (FileException $e) {
                $this->addFlash('error', 'Erreur lors du téléversement : ' . $e->getMessage());
                continue;
            }

            $doc = new DocumentMission();
            $doc->setFilename($newFilename)
                ->setOriginalName($original)
                ->setMimeType($file->getClientMimeType() ?? 'application/octet-stream')
                ->setSize($file->getSize() ?? 0)
                ->setUploadedBy($this->getUser()?->getUserIdentifier());
            $rapport->addDocument($doc);
            $count++;
        }

        $this->em->flush();
        $this->addFlash('success', "$count document(s) ajouté(s).");
        return $this->redirectToRoute('app_rapport_show', ['id' => $rapport->getId()]);
    }

    #[Route('/{id}/document/{docId}/download', name: 'app_rapport_document', methods: ['GET'])]
    public function downloadDocument(
        RapportMission $rapport,
        int $docId,
    ): Response {
        $doc = null;
        foreach ($rapport->getDocuments() as $d) {
            if ($d->getId() === $docId) { $doc = $d; break; }
        }
        if (!$doc) throw $this->createNotFoundException('Document introuvable.');

        $path = $this->getParameter('kernel.project_dir') . '/public/uploads/rapports/' . $doc->getFilename();
        if (!file_exists($path)) throw $this->createNotFoundException('Fichier introuvable.');

        return (new BinaryFileResponse($path))
            ->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $doc->getOriginalName());
    }
}
