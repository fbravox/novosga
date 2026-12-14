<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Usuario;
use App\Repository\PrioridadeRepository;
use App\Security\UserProvider;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Novosga\Entity\AtendimentoInterface;
use Novosga\Service\AtendimentoServiceInterface;
use Novosga\Service\ServicoServiceInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class MonitorAcoesController extends AbstractController
{
    public function transferir(Request $request, int $id, EntityManagerInterface $em,
        AtendimentoServiceInterface $atendimentos, ServicoServiceInterface $servicos): JsonResponse
    {
        return $this->executar($request, $id, 'servico', $em, $atendimentos,
            static function (AtendimentoInterface $senha, Usuario $usuario, int $destino) use ($atendimentos, $servicos): void {
                foreach ($servicos->servicosUnidade($senha->getUnidade(), ['ativo' => true]) as $opcao) {
                    if ($opcao->getServico()->getId() === $destino
                        && $senha->getServico()->getId() !== $destino) {
                        $atendimentos->transferir($senha, $usuario, $opcao->getServico(), $senha->getPrioridade());
                        return;
                    }
                }
                throw new BadRequestHttpException('Selecione outro serviço ativo desta unidade.');
            });
    }

    public function prioridade(Request $request, int $id, EntityManagerInterface $em,
        AtendimentoServiceInterface $atendimentos, PrioridadeRepository $prioridades): JsonResponse
    {
        return $this->executar($request, $id, 'prioridade', $em, $atendimentos,
            static function (AtendimentoInterface $senha, Usuario $usuario, int $destino) use ($atendimentos, $prioridades): void {
                foreach ($prioridades->findAtivas() as $opcao) {
                    if ($opcao->getId() === $destino && $senha->getPrioridade()->getId() !== $destino) {
                        $atendimentos->transferir($senha, $usuario, $senha->getServico(), $opcao);
                        return;
                    }
                }
                throw new BadRequestHttpException('Selecione outra prioridade ativa.');
            });
    }

    private function executar(Request $request, int $id, string $campo, EntityManagerInterface $em,
        AtendimentoServiceInterface $atendimentos, callable $acao): JsonResponse
    {
        $usuario = $this->getUser();
        if (!$usuario instanceof Usuario
            || (!$usuario->isAdmin() && !$this->isGranted(UserProvider::roleName('novosga.monitor')))
            || !$this->isCsrfTokenValid('monitor-acoes', $request->headers->get('X-CSRF-Token'))) {
            throw $this->createAccessDeniedException();
        }

        $dados = $request->toArray();
        if (array_keys($dados) !== [$campo] || !is_int($dados[$campo]) || $dados[$campo] <= 0) {
            throw new BadRequestHttpException('Destino inválido.');
        }
        $unidade = $usuario->getLotacao()?->getUnidade();
        if (!$unidade) {
            throw $this->createAccessDeniedException();
        }

        return $em->wrapInTransaction(function () use ($em, $atendimentos, $id, $unidade, $acao, $usuario, $dados, $campo): JsonResponse {
            $senha = $atendimentos->getById($id);
            if (!$senha || $senha->getUnidade()->getId() !== $unidade->getId()) {
                throw $this->createNotFoundException();
            }
            $em->refresh($senha, LockMode::PESSIMISTIC_WRITE);
            if ($senha->getStatus() !== AtendimentoServiceInterface::SENHA_EMITIDA || $senha->getDataFim() !== null) {
                throw new ConflictHttpException('Somente senhas aguardando podem ser alteradas.');
            }
            $acao($senha, $usuario, $dados[$campo]);

            return $this->json(['data' => [
                'id' => $id,
                'servico' => $senha->getServico()->getId(),
                'prioridade' => $senha->getPrioridade()->getId(),
            ]]);
        });
    }
}
