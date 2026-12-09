# Nuvia (누비아)

Nuvia는 작물의 재배 일정과 구역별 환경 데이터를 한곳에서 관리하는 웹 앱입니다. 작물별 생육 기록을 남기고, 온도와 습도의 변화를 차트로 확인할 수 있습니다.

## 주요 기능

| 화면 | 기능 |
| --- | --- |
| 대시보드 | 작물 현황, 즐겨찾기, 최근 기록, 구역별 환경 추이 확인 |
| 작물 관리 | 작물 등록·수정, 이름·구역 검색, 즐겨찾기, 작물별 기록 추가 |
| 환경 관리 | 구역별 온도·습도 기록, 정상 범위 설정, 범위 이탈 여부와 추이 확인 |
| CSV 내보내기 | 작물과 환경 기록 다운로드 |
| 마이페이지 | 회원 정보 수정과 로그아웃 |

## 기술 스택

| 구분 | 사용 기술 | 역할 |
| --- | --- | --- |
| 프런트엔드 | HTML, CSS, JavaScript | 데스크톱·모바일 화면과 입력 폼, 화면 동작 구현 |
| 백엔드 | PHP 8.1+, PDO | 세션과 폼 요청 처리, 입력값 검증, 데이터베이스 연결 |
| 데이터베이스 | MySQL 또는 MariaDB | 회원·작물·재배 기록·구역별 환경 데이터 저장 및 조회 |
| 시각화 | Chart.js | 구역별 최근 7일 환경 데이터의 일별 평균 그래프 표시 |
| 로컬 실행 | XAMPP, Apache | 로컬 웹서버에서 앱 실행 및 테스트 |
| 설계·협업 | Figma, Git, GitHub | 화면 설계, 버전 관리, PR을 통한 변경 통합 |

## 로컬 실행

Apache, MySQL 또는 MariaDB, PHP 8.1 이상이 필요합니다. PHP에서 `pdo_mysql`과 `mbstring` 확장을 활성화하세요. 환경 추이 차트는 CDN에서 Chart.js를 불러옵니다.

1. XAMPP의 `htdocs` 아래에 저장소를 `Nuvia` 폴더로 복제합니다. 앱은 `/Nuvia` 경로를 사용합니다.
2. XAMPP에서 MySQL을 시작합니다. phpMyAdmin 또는 MySQL 클라이언트로 `utf8mb4` 문자 집합을 사용하는 `nuvia` 데이터베이스를 생성한 뒤, 다음 순서로 SQL 파일을 가져옵니다.
   1. [schema.sql](database/schema.sql)
   2. [measurements.sql](database/measurements.sql)
   3. [crop_records.sql](database/crop_records.sql)
   4. [environment_readings.sql](database/environment_readings.sql)
   5. [environment_thresholds.sql](database/environment_thresholds.sql)
3. Apache가 실행되는 환경에 `NUVIA_DB_USER`와 `NUVIA_DB_PASSWORD`를 설정합니다. 예를 들어 로컬 Apache 설정 파일에 아래처럼 추가하고 실제 DB 계정 값으로 바꾼 뒤 Apache를 시작하거나 재시작합니다. 기본 DB 주소는 `127.0.0.1:3306`입니다.

   ```apache
   SetEnv NUVIA_DB_USER "your_db_user"
   SetEnv NUVIA_DB_PASSWORD "your_db_password"
   ```

4. [http://localhost/Nuvia/](http://localhost/Nuvia/)에 접속해 회원가입하고 로그인합니다. 환경 관리에서 새 구역의 첫 환경 기록을 저장하면 작물 등록 시 해당 구역을 선택할 수 있습니다.

## 프로젝트 구조

| 경로 | 역할 |
| --- | --- |
| `index.php` | 접속 시 로그인 여부에 따라 화면 이동 |
| `pages/` | 로그인, 대시보드, 작물 관리, 환경 관리, 마이페이지 |
| `actions/` | 폼 요청 처리와 CSV 다운로드 |
| `app/` | 데이터베이스 연결과 환경 데이터 처리 |
| `includes/` | 공통 내비게이션, 알림, 환경 추이 차트 구성 |
| `assets/` | CSS, JavaScript, 이미지 |
| `database/` | 테이블 생성 SQL |
