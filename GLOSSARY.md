# Jeu-vote.fr

Ce contexte décrit l’évaluation des propositions politiques, les résultats associés et leur comparaison entre utilisateurs.

## Langage

**Note** : Évaluation entière attribuée par un utilisateur à une proposition, sur une échelle de -3 à +3. Une note reste modifiable tant qu’elle n’est pas verrouillée.
_À éviter_ : proposition validée (pour une note simplement enregistrée)

**Note verrouillée** : **Note** que l’utilisateur ne peut plus modifier après la validation d’un questionnaire contenant la proposition. Elle est commune à tous les questionnaires qui contiennent cette proposition. Une **modification de fond** la supprime.
_À éviter_ : note validée

**Proposition active** : Proposition disponible dans le périmètre considéré. La proposition et son candidat doivent tous deux être actifs.

**Désactivation** : Retrait d’une proposition ou d’un candidat qui exclut les propositions concernées des évaluations et des calculs tout en conservant les notes et leurs verrouillages. Le retrait d’un candidat préserve l’état individuel de chaque proposition.
_À éviter_ : suppression définitive pour désigner un retrait du catalogue

**Modification de fond** : Changement du sens d’une proposition qui entraîne la suppression de toutes ses notes, même verrouillées, et exige une nouvelle évaluation.

**Correction orthographique** : Correction de forme qui préserve le sens de la proposition, les notes et leurs verrouillages.

**Questionnaire hors périmètre** : Questionnaire sans **proposition active**, exclu de la progression et des conditions de validation des résultats agrégés.

**Questionnaire validé** : Questionnaire qui contient au moins une **proposition active** et dont toutes les propositions actives ont une **note verrouillée**. Sa validation peut être manuelle ou automatique lorsque toutes les notes sont déjà verrouillées par d’autres questionnaires.
_À éviter_ : questionnaire terminé (sauf pour le statut d’interface)

**Grand thème** : Regroupement de plusieurs questionnaires portant sur un même domaine. Ses résultats et comparaisons couvrent les propositions de ces questionnaires.

**Périmètre global** : Ensemble des propositions actives dont les notes sont verrouillées pour un utilisateur. Une comparaison globale ne porte que sur les propositions verrouillées pour les deux profils.

