<?php

namespace App\Entity;

use App\Repository\MissionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
// UGF and CentreGestion are in the same namespace — no extra use needed

#[ORM\Entity(repositoryClass: MissionRepository::class)]
class Mission
{
    const STATUT_PLANIFIEE = 'planifiée';
    const STATUT_EN_COURS = 'en cours';
    const STATUT_TERMINEE = 'terminée';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    private ?string $nom = null;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $foretClassee = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $dateDebut = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $dateFinPrevue = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_PLANIFIEE;

    #[ORM\OneToMany(targetEntity: Rotation::class, mappedBy: 'mission', cascade: ['persist'])]
    #[ORM\OrderBy(['numeroRotation' => 'ASC'])]
    private Collection $rotations;

    #[ORM\ManyToMany(targetEntity: UGF::class)]
    #[ORM\JoinTable(name: 'mission_ugf')]
    private Collection $ugfs;

    #[ORM\ManyToMany(targetEntity: CentreGestion::class)]
    #[ORM\JoinTable(name: 'mission_centre')]
    private Collection $centresParticipants;

    public function __construct()
    {
        $this->rotations = new ArrayCollection();
        $this->ugfs = new ArrayCollection();
        $this->centresParticipants = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(string $nom): static { $this->nom = $nom; return $this; }

    public function getForetClassee(): ?string { return $this->foretClassee; }
    public function setForetClassee(?string $foretClassee): static { $this->foretClassee = $foretClassee; return $this; }

    public function getDateDebut(): ?\DateTimeInterface { return $this->dateDebut; }
    public function setDateDebut(?\DateTimeInterface $dateDebut): static { $this->dateDebut = $dateDebut; return $this; }

    public function getDateFinPrevue(): ?\DateTimeInterface { return $this->dateFinPrevue; }
    public function setDateFinPrevue(?\DateTimeInterface $dateFinPrevue): static { $this->dateFinPrevue = $dateFinPrevue; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): static { $this->statut = $statut; return $this; }

    public function getRotations(): Collection { return $this->rotations; }
    public function addRotation(Rotation $rotation): static { if (!$this->rotations->contains($rotation)) { $this->rotations->add($rotation); $rotation->setMission($this); } return $this; }
    public function removeRotation(Rotation $rotation): static { if ($this->rotations->removeElement($rotation)) { if ($rotation->getMission() === $this) { $rotation->setMission(null); } } return $this; }

    public function getUgfs(): Collection { return $this->ugfs; }
    public function addUgf(UGF $ugf): static { if (!$this->ugfs->contains($ugf)) { $this->ugfs->add($ugf); } return $this; }
    public function removeUgf(UGF $ugf): static { $this->ugfs->removeElement($ugf); return $this; }

    public function getCentresParticipants(): Collection { return $this->centresParticipants; }
    public function addCentreParticipant(CentreGestion $centre): static { if (!$this->centresParticipants->contains($centre)) { $this->centresParticipants->add($centre); } return $this; }
    public function removeCentreParticipant(CentreGestion $centre): static { $this->centresParticipants->removeElement($centre); return $this; }

    public function __toString(): string { return $this->nom ?? ''; }
}
