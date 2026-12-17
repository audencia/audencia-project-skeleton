#!/bin/sh
# Attend qu'une révision Azure Container Apps fraîchement déployée soit provisionnée et saine,
# et fait échouer le déploiement si elle part en erreur ou ne démarre jamais dans le délai.
#
# Usage : bin/wait_for_revision.sh <groupe-de-ressources> <app> <suffixe-de-révision> <abonnement> [essais] [secondes]
set -eu

RG="$1"
APP="$2"
SUFFIXE="$3"
ABONNEMENT="$4"
ESSAIS="${5:-120}"
PAUSE="${6:-5}"

REVISION="${APP}--${SUFFIXE}"
echo "Attente de la révision ${REVISION} (au plus $((ESSAIS * PAUSE)) s)…"

etat() {
	az containerapp revision show -g "$RG" -n "$APP" --revision "$REVISION" --subscription "$ABONNEMENT" \
		--query "properties.$1" -o tsv 2>/dev/null || echo "Unknown"
}

journaux() {
	az containerapp logs show -g "$RG" -n "$APP" --revision "$REVISION" --container php \
		--subscription "$ABONNEMENT" --tail 60 --type console 2>/dev/null || true
}

i=1
while [ "$i" -le "$ESSAIS" ]; do
	PROVISION=$(etat provisioningState)
	EXECUTION=$(etat runningState)
	SANTE=$(etat healthState)
	echo "  [${i}/${ESSAIS}] provisioning=${PROVISION} running=${EXECUTION} health=${SANTE}"

	case "$PROVISION" in
	Failed)
		echo "Provisionnement en échec."
		journaux
		exit 1
		;;
	esac

	case "$EXECUTION" in
	Failed | Degraded)
		echo "Révision en échec (runningState=${EXECUTION})."
		journaux
		exit 1
		;;
	Running | RunningAtMaxScale)
		if { [ "$PROVISION" = "Succeeded" ] || [ "$PROVISION" = "Provisioned" ]; } && [ "$SANTE" = "Healthy" ]; then
			echo "Révision ${REVISION} en service."
			exit 0
		fi
		;;
	esac

	i=$((i + 1))
	sleep "$PAUSE"
done

echo "La révision ${REVISION} n'est pas devenue saine dans le délai."
journaux
exit 1
