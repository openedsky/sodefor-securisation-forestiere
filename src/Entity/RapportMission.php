<?php

namespace App\Entity;

use App\Repository\RapportMissionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RapportMissionRepository::class)]
class RapportMission
{
    const TYPES = [
        'exploitation_illegale' => 'Exploitation illégale',
        'braconnage'            => 'Braconnage',
        'incendie'              => 'Incendie',
        'occupation_illegale'   => 'Occupation illégale',
        'coupe_abusive'         => 'Coupe abusive',
        'autre'                 => 'Autre',
    ];

    const TYPE_COLORS = [
        'exploitation_illegale' => 'danger',
        'braconnage'            => 'warning',
        'incendie'              => 'danger',
        'occupation_illegale'   => 'secondary',
        'coupe_abusive'         => 'warning',
        'autre'                 => 'info',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Mission::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Mission $mission = null;

    #[ORM\ManyToOne(targetEntity: Rotation::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?Rotation $rotation = null;

    #[ORM\Column(length: 150)]
    private ?string $redacteur = null;

    #[ORM\Column(type: 'date')]
    private ?\DateTimeInterface $dateRapport = null;

    #[ORM\Column(length: 50)]
    private ?string $typeConstat = null;

    #[ORM\Column(type: 'text')]
    private ?string $description = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $mesuresPrises = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $createdBy = null;

    #[ORM\OneToMany(targetEntity: PointGPS::class, mappedBy: 'rapport', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $pointsGps;

    #[ORM\OneToMany(targetEntity: DocumentMission::class, mappedBy: 'rapport', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $documents;

    public function __construct()
    {
        $this->pointsGps = new ArrayCollection();
        $this->documents = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getMission(): ?Mission { return $this->mission; }
    public function setMission(?Mission $mission): static { $this->mission = $mission; return $this; }

    public function getRotation(): ?Rotation { return $this->rotation; }
    public function setRotation(?Rotation $rotation): static { $this->rotation = $rotation; return $this; }

    public function getRedacteur(): ?string { return $this->redacteur; }
    public function setRedacteur(string $redacteur): static { $this->redacteur = $redacteur; return $this; }

    public function getDateRapport(): ?\DateTimeInterface { return $this->dateRapport; }
    public function setDateRapport(?\DateTimeInterface $dateRapport): static { $this->dateRapport = $dateRapport; return $this; }

    public function getTypeConstat(): ?string { return $this->typeConstat; }
    public function setTypeConstat(string $typeConstat): static { $this->typeConstat = $typeConstat; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }

    public function getMesuresPrises(): ?string { return $this->mesuresPrises; }
    public function setMesuresPrises(?string $mesuresPrises): static { $this->mesuresPrises = $mesuresPrises; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): static { $this->createdAt = $createdAt; return $this; }

    public function getCreatedBy(): ?string { return $this->createdBy; }
    public function setCreatedBy(?string $createdBy): static { $this->createdBy = $createdBy; return $this; }

    public function getPointsGps(): Collection { return $this->pointsGps; }
    public function addPointGps(PointGPS $point): static
    {
        if (!$this->pointsGps->contains($point)) {
            $this->pointsGps->add($point);
            $point->setRapport($this);
        }
        return $this;
    }
    public function removePointGps(PointGPS $point): static
    {
        if ($this->pointsGps->removeElement($point)) {
            if ($point->getRapport() === $this) { $point->setRapport(null); }
        }
        return $this;
    }

    public function getDocuments(): Collection { return $this->documents; }
    public function addDocument(DocumentMission $doc): static
    {
        if (!$this->documents->contains($doc)) {
            $this->documents->add($doc);
            $doc->setRapport($this);
        }
        return $this;
    }
    public function removeDocument(DocumentMission $doc): static
    {
        if ($this->documents->removeElement($doc)) {
            if ($doc->getRapport() === $this) { $doc->setRapport(null); }
        }
        return $this;
    }

    public function getTypeConstatLabel(): string
    {
        return self::TYPES[$this->typeConstat] ?? $this->typeConstat ?? '';
    }

    public function getTypeConstatColor(): string
    {
        return self::TYPE_COLORS[$this->typeConstat] ?? 'secondary';
    }

    public function __toString(): string
    {
        return sprintf('Rapport #%d — %s', $this->id ?? 0, $this->typeConstat ?? '');
    }
}
