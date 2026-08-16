<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'There is already an account with this email')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank()]
    #[Assert\Email()]
    private ?string $email = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    #[Assert\NotBlank()]
    //#[Assert\Regex(pattern: "#^(?=.*[A-Za-z])(?=.*?[0-9]).{8,20}$#", message: 'Le Mot de passe n\'est pas valide')]
    private ?string $password = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank()]
    #[Assert\Length(max: 180)]
    private ?string $nom = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank()]
    #[Assert\Length(max: 180)]
    private ?string $prenom = null;

    #[ORM\Column(length: 40)]
    #[Assert\NotBlank()]
    #[Assert\Length(max: 40)]
    //#[Assert\Type(type: Types::INTEGER)]
    //#[Assert\Regex(pattern: "#^\+?[1-9]\d{1,14}$#")]
    private ?string $telephone = null;

    #[ORM\Column]
    private ?bool $actif = null;

    /**
     * @var Collection<int, Sortie>
     */
    #[ORM\ManyToMany(targetEntity: Sortie::class, mappedBy: 'sortiesInscrites')]
    private Collection $utilisateursInscrits;

    /**
     * @var Collection<int, Sortie>
     */
    #[ORM\OneToMany(targetEntity: Sortie::class, mappedBy: 'organisateur')]
    private Collection $utilisateurOrganisateur;

    #[ORM\ManyToOne(inversedBy: 'utilisateurs')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Campus $campus = null;

    #[ORM\Column(length: 180)]
    private ?string $pseudo = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $filename = null;

    public function __construct()
    {
        $this->utilisateursInscrits = new ArrayCollection();
        $this->utilisateurOrganisateur = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        return $this->roles;
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getFilename(): ?string
    {
        return $this->filename;
    }

    public function setFilename(?string $filename): static
    {
        $this->filename = $filename;
        return $this;
    }


    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, to be removed when upgrading to Symfony 8
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(string $telephone): static
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function isActif(): ?bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    /**
     * @return Collection<int, Sortie>
     */
    public function getUtilisateursInscrits(): Collection
    {
        return $this->utilisateursInscrits;
    }

    public function addUtilisateursInscrits(Sortie $sortiesInscrite): static
    {
        if (!$this->utilisateursInscrits->contains($sortiesInscrite)) {
            $this->utilisateursInscrits->add($sortiesInscrite);
            $sortiesInscrite->addSortiesInscrite($this);
        }

        return $this;
    }

    public function removeUtilisateursInscrits(Sortie $sortiesInscrite): static
    {
        if ($this->utilisateursInscrits->removeElement($sortiesInscrite)) {
            $sortiesInscrite->removeSortiesInscrite($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, Sortie>
     */
    public function getUtilisateurOrganisateur(): Collection
    {
        return $this->utilisateurOrganisateur;
    }

    public function addUtilisateurOrganisateur(Sortie $utilisateurOrganisateur): static
    {
        if (!$this->utilisateurOrganisateur->contains($utilisateurOrganisateur)) {
            $this->utilisateurOrganisateur->add($utilisateurOrganisateur);
            $utilisateurOrganisateur->setOrganisateur($this);
        }

        return $this;
    }

    public function removeUtilisateurOrganisateur(Sortie $utilisateurOrganisateur): static
    {
        if ($this->utilisateurOrganisateur->removeElement($utilisateurOrganisateur)) {
            // set the owning side to null (unless already changed)
            if ($utilisateurOrganisateur->getOrganisateur() === $this) {
                $utilisateurOrganisateur->setOrganisateur(null);
            }
        }

        return $this;
    }

    public function getCampus(): ?Campus
    {
        return $this->campus;
    }

    public function setCampus(?Campus $campus): static
    {
        $this->campus = $campus;

        return $this;
    }

    public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    public function setPseudo(string $pseudo): static
    {
        $this->pseudo = $pseudo;

        return $this;
    }
}
