# Multilingual Template Integrity for Elementor

[English](README.md) | **繁體中文**

**[下載 WordPress 安裝包 · 1.17.4 ZIP](https://github.com/ragsitemap-maker/Multilingual-Template-Integrity-for-Elementor/releases/download/v1.17.4/polylang-elementor-archive-bridge-1.17.4.zip)**  ·  [版本說明](https://github.com/ragsitemap-maker/Multilingual-Template-Integrity-for-Elementor/releases/tag/v1.17.4)

WordPress 6.5+  ·  PHP 7.4+

保護 Elementor 多語範本完整性、Polylang 語言連結與範本編輯。

原名 Polylang Elementor Archive Bridge。前一個名稱為 Template Integrity Bridge for Elementor。更新至 `1.17.4` 時會沿用原外掛識別。

## 安裝與更新

1. 更新前請備份網站檔案與資料庫。下載上方的 `polylang-elementor-archive-bridge-1.17.4.zip`。
2. 在 WordPress 後台開啟「外掛 → 安裝外掛 → 上傳外掛」，上傳原始 ZIP 並啟用。
3. 更新時請保留 `polylang-elementor-archive-bridge/` 目錄名稱。GitHub 自動產生的 Source code 壓縮檔僅供查看原始碼。

## 開始使用

前往「設定 > Multilingual Template」。各分頁獨立儲存設定。

- **Multilingual Integrity** 會對應 Polylang 分類條件，可選用快取保護與 Polylang 語言選單 Fallback Integrity。
- **Template Protection** 可修正彙整頁的 ACF 分類情境，也能保護巢狀 Loop Item 的儲存操作。
- **Taxonomy Recovery** 提供「重建選取的 Taxonomy Archive 多語系連結」。執行前請備份資料庫，僅選取受影響的分類法。

### 搭配 Loop Rendering

請先將本外掛更新至 1.17.0 以上，再啟用 [Loop Rendering for Elementor](https://github.com/ragsitemap-maker/Loop-Rendering-for-Elementor)。Loop 重複渲染及 Carousel 初始版面由這個獨立外掛管理。

這是獨立開發的相容性外掛，與 Elementor 和 Polylang 沒有隸屬關係。

授權方式 · [GPL-2.0-or-later](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html)
