<?php

namespace App\Services\Achats;

use App\Enums\PurchaseOrderStatus;
use App\Models\PurchaseOrder;
use App\Services\Achats\Exceptions\TransitionInvalidePurchaseOrderException;

/**
 * Owns the purchase-order lifecycle's simple (non-reception) status
 * transitions:
 *
 *   brouillon -> envoyee -> confirmee -> partiellement_recue -> recue
 *                                    \-> annulee
 *
 * Reception itself (confirmee/partiellement_recue -> partiellement_recue/
 * recue) is NOT handled here — see PurchaseOrderReceptionService, which also
 * computes per-line discrepancies/incidents rather than a bare status flip.
 *
 * ## `annuler` guard — judgment call, documented
 *
 * Cancellation is only allowed from brouillon, envoyee or confirmee: once
 * ANY reception has been recorded (statut already partiellement_recue or
 * recue), physical stock has already arrived and may already have been
 * folded into Agent Stock's classification / Agent Approvisionnement's
 * reliability scoring — silently cancelling at that point would leave that
 * already-received stock's paperwork in a contradictory state. A real ERP
 * might support a "retour fournisseur" workflow for that case, but this
 * module is explicitly not an ERP (see CLAUDE.md's Mission scope), so
 * cancellation after any reception is simply blocked with a clear French
 * error rather than half-supporting a returns workflow.
 */
final class PurchaseOrderLifecycleService
{
    public function envoyer(PurchaseOrder $purchaseOrder): void
    {
        $this->assertStatut($purchaseOrder, PurchaseOrderStatus::Brouillon, PurchaseOrderStatus::Envoyee);

        $purchaseOrder->update(['statut' => PurchaseOrderStatus::Envoyee->value]);
    }

    public function confirmer(PurchaseOrder $purchaseOrder): void
    {
        $this->assertStatut($purchaseOrder, PurchaseOrderStatus::Envoyee, PurchaseOrderStatus::Confirmee);

        $purchaseOrder->update(['statut' => PurchaseOrderStatus::Confirmee->value]);
    }

    public function annuler(PurchaseOrder $purchaseOrder): void
    {
        $autorises = [PurchaseOrderStatus::Brouillon, PurchaseOrderStatus::Envoyee, PurchaseOrderStatus::Confirmee];

        if (! in_array($purchaseOrder->statut, $autorises, true)) {
            $dejaRecue = in_array(
                $purchaseOrder->statut,
                [PurchaseOrderStatus::PartiellementRecue, PurchaseOrderStatus::Recue],
                true,
            );

            throw new TransitionInvalidePurchaseOrderException(
                $dejaRecue
                    ? "Impossible d'annuler cette commande : une réception a déjà été enregistrée."
                    : 'Cette commande est déjà annulée et ne peut plus être modifiée.',
            );
        }

        $purchaseOrder->update(['statut' => PurchaseOrderStatus::Annulee->value]);
    }

    private function assertStatut(PurchaseOrder $purchaseOrder, PurchaseOrderStatus $attendu, PurchaseOrderStatus $suivant): void
    {
        if ($purchaseOrder->statut !== $attendu) {
            throw new TransitionInvalidePurchaseOrderException(sprintf(
                'Action impossible : la commande doit être au statut « %s » pour passer à « %s » (statut actuel : « %s »).',
                $attendu->label(),
                $suivant->label(),
                $purchaseOrder->statut->label(),
            ));
        }
    }
}
