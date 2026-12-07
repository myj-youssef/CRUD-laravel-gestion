<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

class RechercherPersonne implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): string
    {
        return 'Transforme la recherche en filtres cumulés sur un annuaire. '
            ."Un nom doit être recopié depuis la demande, sans l'inventer. Si un nom seul est ambigu, utilise nom_ou_prenom. "
            .'Les dates utilisent AAAA-MM-JJ. Pour une année de naissance, utilise le 1er janvier et le 31 décembre. '
            .'Pour un âge, utilise age_min et age_max. Les valeurs numériques sont des bornes inclusives. '
            .'Les mentions autorisées sont Très Bien, Bien, Assez Bien, Passable et Ajourné. '
            .'Si la demande ne peut pas être représentée (critère inconnu, négation, plusieurs alternatives ou une demande hors recherche), '
            .'mets comprise à false. Utilise null pour chaque filtre absent. Ne produis ni SQL ni réponses inventées.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'comprise' => $schema->boolean()->required(),
            'nom' => $schema->string()->nullable()->required(),
            'prenom' => $schema->string()->nullable()->required(),
            'nom_ou_prenom' => $schema->string()->nullable()->required(),
            'cin' => $schema->string()->nullable()->required(),
            'email' => $schema->string()->nullable()->required(),
            'telephone' => $schema->string()->nullable()->required(),
            'mention' => $schema->string()->nullable()->required(),
            'naissance_debut' => $schema->string()->nullable()->required(),
            'naissance_fin' => $schema->string()->nullable()->required(),
            'age_min' => $schema->integer()->nullable()->required(),
            'age_max' => $schema->integer()->nullable()->required(),
            'moyenne_min' => $schema->number()->nullable()->required(),
            'moyenne_max' => $schema->number()->nullable()->required(),
        ];
    }
}
