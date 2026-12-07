<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }
?>
<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - 도움말</title>
        <?php require __DIR__ . '/../includes/head.php'; ?>
    </head>
    <body>
        <?php require __DIR__ . '/../includes/navigation.php'; ?>
        <main class="workspace">
            <a class="back-link" href="./mypage.php">← 마이 페이지</a>
            <h1>도움말</h1>
            <section class="panel notice">
                <h2>누비아 사용 가이드</h2>
                <p>작물 등록부터 환경 확인까지, 농장 관리의 기본을 알아보세요.</p>
            </section>
            <div class="guide-grid">
                <section class="panel">
                    <h2><a href="./crops/form.php">작물 등록</a></h2>
                    <p>작물 정보와 정식일, 수확 예정일을 입력하고 재배 구역을 선택하세요.</p>
                </section>
                <section class="panel">
                    <h2><a href="./environment.php">환경 확인</a></h2>
                    <p>환경 관리에서 센서 연결 상태를 확인할 수 있어요.</p>
                </section>
                <section class="panel">
                    <h2><a href="./crops/crop_overview.php">재배 기록 관리</a></h2>
                    <p>작물 상세에서 ‘기록 추가’를 선택해 온도, 습도와 토양 수분을 기록하세요.</p>
                </section>
            </div>
            <section class="panel guide-faq">
                <h2>자주 묻는 질문</h2>
                <dl>
                    <dt>등록한 작물은 어디에서 확인하나요?</dt>
                    <dd>작물 관리에서 목록을 열고 작물을 선택하면 상세 정보를 볼 수 있어요.</dd>
                    <dt>아이디와 비밀번호는 어디에서 변경하나요?</dt>
                    <dd>마이 페이지의 ‘회원 정보 수정’에서 변경할 수 있어요.</dd>
                </dl>
            </section>
        </main>
    </body>
</html>
