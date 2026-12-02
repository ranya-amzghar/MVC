<?php

require_once dirname(__DIR__) . '/services/SectionService.php';

class SectionController
{
    private SectionService $service;

    public function __construct()
    {
        $this->service = new SectionService();
    }

    /**
     * GET /sections : retourne la liste de toutes les sections.
     */
    public function index(): void
    {
        $this->executeJsonAction(function (): void {
            $this->jsonResponse($this->service->listerSections());
        });
    }

    /**
     * POST /sections : crée une nouvelle section à partir du corps JSON.
     */
    public function store(): void
    {
        $this->executeJsonAction(function (): void {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!is_array($input)) {
                throw new InvalidArgumentException('Données JSON invalides');
            }

            $this->jsonResponse($this->service->ajouterSection($input), 201);
        });
    }

    /**
     * Exécute une action de contrôleur avec gestion uniforme des en-têtes et exceptions.
     */
    private function executeJsonAction(callable $action): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        try {
            $action();
        } catch (InvalidArgumentException $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        } catch (PDOException $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Erreur MySQL',
            ], 500);
        } catch (Throwable $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Envoie une réponse JSON avec le code HTTP spécifié.
     */
    private function jsonResponse(mixed $data, int $statusCode = 200): void
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
        }

        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
