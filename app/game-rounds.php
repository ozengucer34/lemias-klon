<?php

declare(strict_types=1);

function current_round(int $user, int $game): ?array
{
    $row = query('SELECT * FROM game_rounds WHERE user_id = ? AND game_id = ? AND month = ?',
        [$user, $game, istanbul_date('Y-m')])->fetch();
    if ($row === false) {
        return null;
    }
    $row['cards'] = json_decode($row['state'], true, 16, JSON_THROW_ON_ERROR);
    return $row;
}

function adjust_wallet(int $userId, int $delta): void
{
    $balance = wallet_balance($userId) + $delta;
    if ($balance < 0) {
        abort_request(422, 'Oyun puanın bu işlem için yeterli değil.');
    }
    query(
        'INSERT INTO game_wallets (user_id, month, balance) VALUES (?, ?, ?)
         ON CONFLICT(user_id, month) DO UPDATE SET balance = excluded.balance',
        [$userId, istanbul_date('Y-m'), $balance]
    );
}

function round_action(array $user): never
{
    rate_limit('game_round', (string) $user['id'], 60, 35);
    $id = positive_id(form_value('id'));
    $action = form_value('action');
    $slug = transaction(static function () use ($user, $id, $action): string {
        portal_require_active_account($user);
        $game = catalog_item('game', $id);
        $engine = $game ? catalog_meta($game)['engine'] : '';
        if (!$game || !in_array($engine, ['blackjack', 'mayin'], true)) {
            abort_request(404, 'Oyun bulunamadı.');
        }
        $old = current_round($user['id'], $id);
        if ($action === 'start') {
            if (!event_open($game) || ($old && !$old['finished'])) {
                abort_request(409, 'Önce açık turu tamamla.');
            }
            $bet = bounded_number('bet', 10, 1000);
            adjust_wallet($user['id'], -$bet);
            $state = start_round($engine);
        } else {
            if (!$old || $old['finished'] || $old['step'] !== positive_id(form_value('step'))) {
                abort_request(409, 'Tur değişti. Oyunu yeniden aç.');
            }
            $bet = $old['bet'];
            $state = $old['cards'];
        }
        if ($engine === 'blackjack') {
            [$bet, $finished, $reward, $label] = blackjack_action($state, $action, $bet, $user['id']);
        } else {
            [$finished, $reward, $label] = mines_action($state, $action, $bet);
        }
        if ($finished && $reward > 0) {
            adjust_wallet($user['id'], $reward);
        }
        query(
            'INSERT INTO game_rounds (user_id, game_id, month, step, bet, state, finished, reward, label)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT(user_id, game_id, month) DO UPDATE SET step = excluded.step, bet = excluded.bet,
             state = excluded.state, finished = excluded.finished, reward = excluded.reward, label = excluded.label',
            [$user['id'], $id, istanbul_date('Y-m'), ($old['step'] ?? 0) + 1, $bet,
                encode_details($state), (int) $finished, $reward, $label]
        );
        return $game['slug'];
    });
    redirect('/oyun/' . $slug);
}

function start_round(string $engine): array
{
    $random = new Random\Randomizer(new Random\Engine\Secure());
    if ($engine === 'blackjack') {
        $deck = $random->shuffleArray(range(0, 51));
        $player = [array_pop($deck), array_pop($deck)];
        $dealer = [array_pop($deck), array_pop($deck)];
        return compact('deck', 'player', 'dealer');
    }
    return ['mines' => array_slice($random->shuffleArray(range(1, 25)), 0, 3), 'revealed' => []];
}

function blackjack_action(array &$state, string $action, int $bet, int $userId): array
{
    if (!in_array($action, ['start', 'hit', 'stand', 'double'], true)) {
        abort_request(422, 'Kart seçimi geçersiz.');
    }
    if ($action === 'double') {
        if (count($state['player']) !== 2) {
            abort_request(422, 'Bu turda puanı ikiye katlayamazsın.');
        }
        adjust_wallet($userId, -$bet);
        $bet *= 2;
    }
    if ($action === 'hit' || $action === 'double') {
        $state['player'][] = array_pop($state['deck']);
    }
    $player = blackjack_total($state['player']);
    $dealer = blackjack_total($state['dealer']);
    if ($action === 'start' && ($player === 21 || $dealer === 21)) {
        $reward = $player === 21 ? ($dealer === 21 ? $bet : intdiv($bet * 5, 2)) : 0;
        return [$bet, true, $reward, 'Blackjack'];
    }
    if ($player < 21 && in_array($action, ['start', 'hit'], true)) {
        return [$bet, false, 0, ''];
    }
    while ($dealer < 17 && $player <= 21) {
        $state['dealer'][] = array_pop($state['deck']);
        $dealer = blackjack_total($state['dealer']);
    }
    $reward = $player > 21 ? 0 : ($dealer > 21 || $player > $dealer ? $bet * 2 : ($player === $dealer ? $bet : 0));
    return [$bet, true, $reward, $reward > $bet ? 'Kazandın' : ($reward === $bet ? 'Berabere' : 'Tur sona erdi')];
}

function mines_action(array &$state, string $action, int $bet): array
{
    if ($action === 'start') {
        return [false, 0, ''];
    }
    if ($action === 'withdraw' && $state['revealed']) {
        return [true, mines_reward($bet, count($state['revealed'])), 'Puanlarını aldın'];
    }
    if ($action !== 'reveal') {
        abort_request(422, 'Kare seçimi geçersiz.');
    }
    $cell = bounded_number('cell', 1, 25);
    if (in_array($cell, $state['revealed'], true)) {
        abort_request(409, 'Bu kare daha önce açıldı.');
    }
    if (in_array($cell, $state['mines'], true)) {
        return [true, 0, 'Mayın çıktı'];
    }
    $state['revealed'][] = $cell;
    if (count($state['revealed']) === 22) {
        return [true, mines_reward($bet, 22), 'Bütün elmasları buldun'];
    }
    return [false, 0, ''];
}

function mines_reward(int $bet, int $revealed): int
{
    $payout = $bet * 0.96;
    for ($i = 0; $i < $revealed; $i++) {
        $payout *= (25 - $i) / (22 - $i);
    }
    return (int) floor($payout);
}

function playing_card(int $card): string
{
    $rank = ['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'][$card % 13];
    return $rank . ['♠', '♥', '♣', '♦'][intdiv($card, 13)];
}

function return_open_game_points(int $gameId): void
{
    foreach (query('SELECT user_id, bet FROM game_rounds WHERE game_id = ? AND month = ? AND finished = 0',
        [$gameId, istanbul_date('Y-m')])->fetchAll() as $row) {
        adjust_wallet($row['user_id'], $row['bet']);
    }
    query("UPDATE game_rounds SET finished = 1, label = 'Oyun kaldırıldı' WHERE game_id = ? AND finished = 0", [$gameId]);
}
