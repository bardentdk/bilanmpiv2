<?php

namespace App\Http\Controllers;

use App\Models\BilanMPI;
use App\Services\GroqService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;

class BilanMPIController extends Controller
{
    public function __construct(
        private GroqService $groqService
    ) {}

    /**
     * Afficher le formulaire
     */
    public function create()
    {
        return Inertia::render('BilanMPI/Create');
    }

    /**
     * Traiter le formulaire et générer le bilan
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'cip' => 'required|string|max:255',
            'formateurs' => 'required|string',
            'notes_brutes' => 'required|string|min:50',
            'texte_ocr' => 'nullable|string', // Texte extrait par OCR côté client
        ]);

        try {
            // Fusionner les notes brutes avec le texte OCR si présent
            if (!empty($validated['texte_ocr'])) {
                $validated['notes_brutes'] .= "\n\n=== INFORMATIONS EXTRAITES DES DOCUMENTS ===\n" . $validated['texte_ocr'];
            }

            // Générer le bilan avec l'IA Groq
            $bilanGenere = $this->groqService->generateBilanMPI($validated);

            // Créer le bilan en base de données
            $bilan = BilanMPI::create([
                'nom' => $validated['nom'],
                'prenom' => $validated['prenom'],
                'cip' => $validated['cip'],
                'formateurs' => $validated['formateurs'],
                'notes_brutes' => $validated['notes_brutes'],
                'bilan_genere' => $bilanGenere,
            ]);

            return redirect()->route('bilans-mpi.show', $bilan->id)
                ->with('success', 'Bilan MPI Phase 1 généré avec succès !');

        } catch (\Exception $e) {
            return back()->withErrors([
                'error' => 'Erreur lors de la génération du bilan : ' . $e->getMessage()
            ])->withInput();
        }
    }

    /**
     * Afficher le bilan généré
     */
    public function show(BilanMPI $bilanMpi)
    {
        return Inertia::render('BilanMPI/Show', [
            'bilan' => $bilanMpi
        ]);
    }

    /**
     * Afficher le formulaire d'édition
     */
    public function edit(BilanMPI $bilanMpi)
    {
        return Inertia::render('BilanMPI/Edit', [
            'bilan' => $bilanMpi
        ]);
    }

    /**
     * Mettre à jour le bilan
     */
    public function update(Request $request, BilanMPI $bilanMpi)
    {
        $validated = $request->validate([
            'nom_apprenant' => 'required|string',
            'formateurs' => 'required|string',
            'parcours' => 'required|string',
            'conditions' => 'required|string',
            'methodes' => 'required|string',
            'module_1' => 'required|string',
            'module_2' => 'required|string',
            'module_3' => 'required|string',
            'module_4' => 'required|string',
            'module_5' => 'required|string',
            'module_6' => 'required|string',
            'module_7' => 'required|string',
            'module_8' => 'required|string',
            'module_9' => 'required|string',
            'module_10' => 'required|string',
            'module_11' => 'required|string',
            'module_12' => 'required|string',
            'module_13' => 'required|string',
            'arret' => 'required|string',
        ]);

        try {
            // Reconstruire le tableau bilan_genere avec les nouvelles données
            $bilanGenereUpdated = [
                'Nom de l\'apprenant' => $validated['nom_apprenant'],
                'Formateurs' => $validated['formateurs'],
                'Parcours' => $validated['parcours'],
                'Conditions' => $validated['conditions'],
                'Méthodes' => $validated['methodes'],
                'Module 1' => $validated['module_1'],
                'Module 2' => $validated['module_2'],
                'Module 3' => $validated['module_3'],
                'Module 4' => $validated['module_4'],
                'Module 5' => $validated['module_5'],
                'Module 6' => $validated['module_6'],
                'Module 7' => $validated['module_7'],
                'Module 8' => $validated['module_8'],
                'Module 9' => $validated['module_9'],
                'Module 10' => $validated['module_10'],
                'Module 11' => $validated['module_11'],
                'Module 12' => $validated['module_12'],
                'Module 13' => $validated['module_13'],
                'Arrêt' => $validated['arret'],
            ];

            $bilanMpi->update([
                'bilan_genere' => $bilanGenereUpdated,
            ]);

            return redirect()->route('bilans-mpi.show', $bilanMpi->id)
                ->with('success', 'Bilan modifié avec succès !');

        } catch (\Exception $e) {
            return back()->withErrors([
                'error' => 'Erreur lors de la modification du bilan : ' . $e->getMessage()
            ])->withInput();
        }
    }

    /**
     * Télécharger le PDF
     */
    public function downloadPdf(BilanMPI $bilanMpi)
    {
        $pdf = Pdf::loadView('pdf.bilan-mpi', ['bilan' => $bilanMpi])
            ->setPaper('a4', 'portrait');

        $filename = sprintf(
            'bilan_mpi_phase1_%s_%s_%s.pdf',
            strtolower($bilanMpi->nom),
            strtolower($bilanMpi->prenom),
            $bilanMpi->created_at->format('Y-m-d')
        );

        return $pdf->download($filename);
    }

    /**
     * Liste des bilans
     */
    public function index()
    {
        $bilans = BilanMPI::orderBy('created_at', 'desc')->paginate(20);

        return Inertia::render('BilanMPI/Index', [
            'bilans' => $bilans
        ]);
    }

    /**
     * Supprimer un bilan
     */
    public function destroy($id)
    {
        try {
            $bilan = BilanMPI::findOrFail($id);
            $bilan->delete();

            return redirect()->route('bilans-mpi.index')
                ->with('success', 'Bilan supprimé avec succès !');

        } catch (\Exception $e) {
            return back()->withErrors([
                'error' => 'Erreur lors de la suppression : ' . $e->getMessage()
            ]);
        }
    }
}