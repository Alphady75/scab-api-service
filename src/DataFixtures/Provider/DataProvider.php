<?php

namespace App\DataFixtures\Provider;

class DataProvider
{
  public function getSystemUsers(): array
  {
    return [
      'DFC' => [
        'username' => 'alphady',
        'email' => 'alphadymondzali78@gmail.com',
        'telephone' => '+242 069652292',
        'nom' => 'BAYINDOULA',
        'prenom' => 'Victoire'
      ],
      'CG' => [
        'username' => 'briggen',
        'email' => 'briggen.mouanga@next-evolution.it.com',
        'telephone' => '+24206 824 54 95',
        'nom' => 'MOUANGA',
        'prenom' => 'Briggen'
      ],
      'DGA' => [
        'username' => 'sarah',
        'email' => 'sarah.mbouaka@next-evolution.it.com',
        'telephone' => '+242 06 616 66 93',
        'nom' => 'MBOUAKA',
        'prenom' => 'Sarah'
      ],
      'CC' => [
        'username' => 'chabrey',
        'email' => 'chabrey.makita@next-evolution.it.com',
        'telephone' => '+242 06 546 6079',
        'nom' => 'MAKITA',
        'prenom' => 'Chabrey'
      ],
    ];
  }

  public function getScabUsers(): array
  {
    return [
      'DFC' => [
        'username' => 'aristide',
        'email' => 'dfc@scab-congo.com',
        'telephone' => '*********',
        'nom' => 'MBOUAKA',
        'prenom' => 'Aristide'
      ],
      'DGA' => [
        'username' => 'marina',
        'email' => 'dga@scab-congo.com',
        'telephone' => '********',
        'nom' => 'NZOMAMBOU',
        'prenom' => 'Marina'
      ],
      'CG' => [
        'username' => 'ulrich',
        'email' => 'controlegestion-pnr@scab-congo.com',
        'telephone' => '**********',
        'nom' => 'LIBA',
        'prenom' => 'Ulrich'
      ],
      'CC' => [
        'username' => 'salhem',
        'email' => 'chefcomptable-pnr@scab-congo.com',
        'telephone' => '***********',
        'nom' => 'MASSAMBA',
        'prenom' => 'Djo Salhem'
      ],
      'DARH' => [
        'username' => 'armand',
        'email' => 'darh@scab-congo.com',
        'telephone' => '***********',
        'nom' => 'MABASSI',
        'prenom' => 'Armand'
      ],
      'AJCC' => [
        'username' => 'olivier',
        'email' => 'adjoint.chefcompta-pnr@scab-congo.com',
        'telephone' => '***********',
        'nom' => 'MAVOUNGOU',
        'prenom' => 'Olivier'
      ],
      'MG' => [
        'username' => 'jeho',
        'email' => 'moyens.generaux@scab-congo.com',
        'telephone' => '***********',
        'nom' => 'TCHIMBOUNGOU',
        'prenom' => 'Jeho'
      ],
      'GA' => [
        'username' => 'petronil',
        'email' => 'gestionnaire-achats@scab-congo.com',
        'telephone' => '***********',
        'nom' => 'LOUNGUIRI',
        'prenom' => 'Pétronil'
      ],
      'AP' => [
        'username' => 'maryse',
        'email' => 'agent.polyvalent@scab-congo.com',
        'telephone' => '***********',
        'nom' => 'MOUROKO',
        'prenom' => 'Maryse'
      ],
      'RSP' => [
        'username' => 'orphey',
        'email' => 'rsp.informatique@scab-congo.com',
        'telephone' => '***********',
        'nom' => 'MOULOUNDA',
        'prenom' => 'Orphey'
      ],
      'API' => [
        'username' => 'navarel',
        'email' => 'applicatifs-info@scab-congo.com',
        'telephone' => '***********',
        'nom' => 'DIANDOUALA',
        'prenom' => 'Navarel'
      ],
    ];
  }
  
  public function getDepartements(): array
  {
    return [
      [
        'code' => 'PNRDAR000000',
        'name' => "DIRECTION ADMINSTRATIVE ET DES RESSOURCES HUMAINES",
        'description' => '',
        'services' => [
          [
            'code' => 'PNRDARSJC000',
            'name' => 'SERVICE JURIDIQUE ET CONTENTIEUX.',
            'description' => ''
          ],
          [
            'code' => 'PNRDARSPA000',
            'name' => 'SECTION PAIE',
            'description' => ''
          ],
          [
            'code' => 'PNRDARSRH000',
            'name' => 'SERVICE DU PERSONNEL ET DES RESSOURCES HUMAINES',
            'description' => ''
          ],
        ]
      ],
      [
        'code' => 'PNRDCC000000',
        'name' => "DIRECTION  COMMERCIALE",
        'description' => '',
        'services' => []
      ],
      [
        'code' => 'PNRDFC000000',
        'name' => "DIRECTION FINANCIERE & COMPTABLE",
        'description' => '',
        'services' => [
          [
            'code' => 'PNRDFCMGE000',
            'name' => 'SERVICE ACHAT ET LOGISTIQUE',
            'description' => ''
          ],
          [
            'code' => 'PNRDFCSCF000',
            'name' => 'SERVICE COMPTABLE  ET FINANCES',
            'description' => ''
          ],
          [
            'code' => 'PNRDFCSFA000',
            'name' => 'SECTION FACTURATION',
            'description' => ''
          ],
          [
            'code' => 'PNRDFCSIN000',
            'name' => 'SECTION INFORMATIQUE',
            'description' => ''
          ],
          [
            'code' => 'PNRDFCSRC000',
            'name' => 'SECTION RECOUVREMENT',
            'description' => ''
          ],
        ]
      ],
      [
        'code' => 'PNRDGALOC000',
        'name' => "DIRECTION GENERALE ADJOINTE",
        'description' => '',
        'services' => [
          [
            'code' => 'PNRDGACGE000',
            'name' => 'CONTROLEUR DE  GESTION',
            'description' => ''
          ],
          [
            'code' => 'PNRDGASDG000',
            'name' => 'SECRETARIAT DGA',
            'description' => ''
          ],
          [
            'code' => 'PNRDGEHSE000',
            'name' => 'SECTION QHSE',
            'description' => ''
          ],
        ]
      ],
      [
        'code' => 'PNRDTO000000',
        'name' => "DIRECTEUR TECHNIQUE ET DES OPERATIONS",
        'description' => '',
        'services' => [
          [
            'code' => 'PNRDTODCT000',
            'name' => 'DEPARTEMENT CYNOTECHNIQUE',
            'description' => ''
          ],
          [
            'code' => 'PNRDGASDG000',
            'name' => 'DEPARTEMENT GARDIENNAGE',
            'description' => ''
          ],
          [
            'code' => 'PNRDGASDT000',
            'name' => 'DEPARTEMENT TELEALARME',
            'description' => ''
          ],
          [
            'code' => 'PNRDGASDTF000',
            'name' => 'DEPARTEMENT TRANSPORT DE FONDS',
            'description' => ''
          ],
        ]
      ],
    ];
  }

  public function getAnnees(): array
  {
    return [
      [
        'name' => '2024',
        'start_at' => '2024-01-01',
        'objectif' => '...'
      ],
      [
        'name' => '2025',
        'start_at' => '2025-01-01',
        'objectif' => '...'
      ],
      [
        'name' => '2026',
        'start_at' => '2026-01-01',
        'objectif' => '...'
      ],
    ];
  }

  public function getArticles(): array
  {
    return [
      [
        'name' => 'Équipements des agents',
        'description' => 'Articles utilisés par les agents de sécurité pour leurs missions quotidiennes.',
        'articles' => [
          [
            'name' => 'Uniforme de sécurité',
            'description' => 'Tenue complète des agents',
            'type' => 'durable'
          ],
          [
            'name' => 'Chaussures de sécurité',
            'description' => 'Chaussures renforcées',
            'type' => 'durable'
          ],
          [
            'name' => 'Gilet de sécurité',
            'description' => 'Gilet haute visibilité',
            'type' => 'durable'
          ],
          [
            'name' => 'Badge agent',
            'description' => 'Carte d’identification',
            'type' => 'durable'
          ],
          [
            'name' => 'Lampe torche',
            'description' => 'Éclairage pour patrouille nocturne',
            'type' => 'durable'
          ],
        ]
      ],
      [
        'name' => 'Communication',
        'description' => 'Équipements de communication entre agents et centre de contrôle.',
        'articles' => [
          [
            'name' => 'Talkie-walkie',
            'description' => 'Radio de communication courte distance',
            'type' => 'durable'
          ],
          [
            'name' => 'Oreillette',
            'description' => 'Accessoire discret pour communication',
            'type' => 'durable'
          ],
          [
            'name' => 'Radio mobile',
            'description' => 'Radio embarquée dans les véhicules',
            'type' => 'durable'
          ],
        ]
      ],
      [
        'name' => 'Sécurité électronique',
        'description' => 'Matériel de surveillance et de protection électronique.',
        'articles' => [
          [
            'name' => 'Caméra CCTV',
            'description' => 'Caméra de surveillance vidéo',
            'type' => 'durable'
          ],
          [
            'name' => 'Enregistreur DVR',
            'description' => 'Stockage des vidéos de surveillance',
            'type' => 'durable'
          ],
          [
            'name' => 'Alarme anti-intrusion',
            'description' => 'Système d’alerte en cas d’intrusion',
            'type' => 'durable'
          ],
          [
            'name' => 'Badgeuse',
            'description' => 'Contrôle d’accès par badge',
            'type' => 'durable'
          ],
          [
            'name' => 'Capteur de mouvement',
            'description' => 'Détection de présence',
            'type' => 'durable'
          ],
        ]
      ],
      [
        'name' => 'Transport de fonds',
        'description' => 'Matériel utilisé pour la sécurisation des valeurs.',
        'articles' => [
          [
            'name' => 'Sac de transport sécurisé',
            'description' => 'Sac scellé pour argent',
            'type' => 'durable'
          ],
          [
            'name' => 'Mallette blindée',
            'description' => 'Protection des fonds sensibles',
            'type' => 'durable'
          ],
          [
            'name' => 'Traceur GPS',
            'description' => 'Suivi des véhicules',
            'type' => 'durable'
          ],
          [
            'name' => 'Coffre sécurisé mobile',
            'description' => 'Stockage temporaire de fonds',
            'type' => 'durable'
          ],
        ]
      ],
      [
        'name' => 'Cynophilie',
        'description' => 'Équipements pour les unités avec chiens de sécurité.',
        'articles' => [
          [
            'name' => 'Harnais chien',
            'description' => 'Équipement de contrôle du chien',
            'type' => 'durable'
          ],
          [
            'name' => 'Laisse renforcée',
            'description' => 'Laisse de sécurité',
            'type' => 'durable'
          ],
          [
            'name' => 'Muselière',
            'description' => 'Protection et contrôle',
            'type' => 'durable'
          ],
          [
            'name' => 'Nourriture chien',
            'description' => 'Alimentation des chiens de service',
            'type' => 'consommable'
          ],
        ]
      ],
      [
        'name' => 'Logistique et maintenance',
        'description' => 'Matériel de support et d’entretien des opérations.',
        'articles' => [
          [
            'name' => 'Batterie rechargeable',
            'description' => 'Alimentation des équipements',
            'type' => 'consommable'
          ],
          [
            'name' => 'Groupe électrogène',
            'description' => 'Source d’énergie autonome',
            'type' => 'durable'
          ],
          [
            'name' => 'Kit de réparation',
            'description' => 'Outils de maintenance',
            'type' => 'consommable'
          ],
          [
            'name' => 'Carburant',
            'description' => 'Alimentation des véhicules',
            'type' => 'consommable'
          ],
        ]
      ],
      [
        'name' => 'Fournitures administratives',
        'description' => 'Matériel de bureau et administratif.',
        'articles' => [
          [
            'name' => 'Ordinateur',
            'description' => 'Poste de travail',
            'type' => 'durable'
          ],
          [
            'name' => 'Imprimante',
            'description' => 'Impression de documents',
            'type' => 'durable'
          ],
          [
            'name' => 'Papier A4',
            'description' => 'Support d’impression',
            'type' => 'consommable'
          ],
          [
            'name' => 'Stylos',
            'description' => 'Écriture administrative',
            'type' => 'consommable'
          ],
        ]
      ],
    ];
  }
}