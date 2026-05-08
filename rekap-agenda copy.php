<?php
// beranda.php — Dashboard ringkasan & aksi cepat (UI ONLY)
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';

ob_start();
?>
<div class="page-title">
  <h1>Rekap Agenda</h1>
  <div class="subhead">Kelola dan rekap data kehadiran siswa</div>
  <div class="actions">
    <button class="btn-export pdf" onclick="showToast('Export PDF (dummy)')">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M14 2V8H20" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      Export PDF
    </button>
    <button class="btn-export print" onclick="showToast('Print (dummy)')">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M6 9V2H18V9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M6 18H4C3.46957 18 2.96086 17.7893 2.58579 17.4142C2.21071 17.0391 2 16.5304 2 16V11C2 10.4696 2.21071 9.96086 2.58579 9.58579C2.96086 9.21071 3.46957 9 4 9H20C20.5304 9 21.0391 9.21071 21.4142 9.58579C21.7893 9.96086 22 10.4696 22 11V16C22 16.5304 21.7893 17.0391 21.4142 17.4142C21.0391 17.7893 20.5304 18 20 18H18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M18 14H6V22H18V14Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      Print
    </button>
  </div>
</div>

<!-- Card dengan Filter -->
<div class="card filter-card">
  <div class="filter-grid">
    <div class="filter-group">
      <label class="filter-label">Pilih Kelas</label>
      <select class="filter-select" id="kelasSelect" onchange="handleKelasChange()">
        <option value="">-- Pilih Kelas --</option>
        <option value="XI-RPL">XI RPL</option>
        <option value="X-RPL">X RPL</option>
        <option value="XII-RPL">XII RPL</option>
      </select>
    </div>
    <div class="filter-group">
      <label class="filter-label">Bulan</label>
      <select class="filter-select">
        <option>Desember</option>
        <option>November</option>
        <option>Oktober</option>
        <option>September</option>
        <option>Agustus</option>
        <option>Juli</option>
        <option>Juni</option>
        <option>Mei</option>
        <option>April</option>
        <option>Maret</option>
        <option>Februari</option>
        <option>Januari</option>
      </select>
    </div>
    <div class="filter-group">
      <label class="filter-label">Tahun</label>
      <select class="filter-select">
        <option>2025</option>
        <option>2024</option>
        <option>2023</option>
      </select>
    </div>
  </div>
  
  <div class="status-section">
    <div class="status-label">Status Kehadiran</div>
    <div class="status-badges">
      <div class="status-badge hadir">
        <span class="badge-icon">H</span>
        <span class="badge-text">Hadir</span>
      </div>
      <div class="status-badge izin">
        <span class="badge-icon">I</span>
        <span class="badge-text">Izin</span>
      </div>
      <div class="status-badge sakit">
        <span class="badge-icon">S</span>
        <span class="badge-text">Sakit</span>
      </div>
      <div class="status-badge alfa">
        <span class="badge-icon">A</span>
        <span class="badge-text">Alfa</span>
      </div>
    </div>
  </div>
  
  <!-- Rekap Table (hidden by default) -->
  <div id="rekapTable" style="display: none;">
    <!-- Summary Cards -->
    <div class="summary-cards">
      <div class="summary-card">
        <div class="summary-icon user">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
            <circle cx="12" cy="7" r="4"/>
          </svg>
        </div>
        <div class="summary-content">
          <div class="summary-label">Total Siswa</div>
          <div class="summary-value">10</div>
        </div>
      </div>
      
      <div class="summary-card">
        <div class="summary-icon check">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <polyline points="20 6 9 17 4 12"/>
          </svg>
        </div>
        <div class="summary-content">
          <div class="summary-label">Rata-rata Hadir</div>
          <div class="summary-value">32%</div>
        </div>
      </div>
      
      <div class="summary-card">
        <div class="summary-icon alert">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
            <line x1="12" y1="9" x2="12" y2="13"/>
            <line x1="12" y1="17" x2="12.01" y2="17"/>
          </svg>
        </div>
        <div class="summary-content">
          <div class="summary-label">Total Izin/Sakit</div>
          <div class="summary-value">4</div>
        </div>
      </div>
      
      <div class="summary-card">
        <div class="summary-icon close">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="18" y1="6" x2="6" y2="18"/>
            <line x1="6" y1="6" x2="18" y2="18"/>
          </svg>
        </div>
        <div class="summary-content">
          <div class="summary-label">Total Alfa</div>
          <div class="summary-value">172</div>
        </div>
      </div>
    </div>
    
    <!-- Notice -->
    <div class="notice-bar">
      — Geser ke kanan untuk melihat data selengkapnya —
    </div>
    
    <!-- Attendance Table -->
    <div class="table-wrapper">
      <table class="attendance-table">
        <thead>
          <tr>
            <th class="sticky-col">NO</th>
            <th class="sticky-col-2">NIS</th>
            <th class="sticky-col-3">NAMA</th>
            <th>1</th><th>2</th><th>3</th><th>4</th><th>5</th><th>6</th><th>7</th>
            <th>8</th><th>9</th><th>10</th><th>11</th><th>12</th><th>13</th><th>14</th>
            <th>15</th><th>16</th><th>17</th><th>18</th><th>19</th><th>20</th><th>21</th>
            <th>22</th><th>23</th><th>24</th><th>25</th><th>26</th><th>27</th><th>28</th>
            <th>29</th><th>30</th><th>31</th>
            <th>S</th><th>I</th><th>A</th><th>%</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="sticky-col">1</td>
            <td class="sticky-col-2">1046</td>
            <td class="sticky-col-3">Murid XI RPL - 01</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="empty">-</td>
            <td class="empty">-</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td>
            <td>0</td><td>0</td><td>17</td><td class="pct">35%</td>
          </tr>
          <tr>
            <td class="sticky-col">2</td>
            <td class="sticky-col-2">1047</td>
            <td class="sticky-col-3">Murid XI RPL - 02</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="a">A</td><td class="h">H</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="empty">-</td>
            <td class="empty">-</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td>
            <td>0</td><td>0</td><td>18</td><td class="pct">30%</td>
          </tr>
          <tr>
            <td class="sticky-col">3</td>
            <td class="sticky-col-2">1048</td>
            <td class="sticky-col-3">Murid XI RPL - 03</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="empty">-</td>
            <td class="empty">-</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td>
            <td>0</td><td>0</td><td>17</td><td class="pct">35%</td>
          </tr>
          <tr>
            <td class="sticky-col">4</td>
            <td class="sticky-col-2">1049</td>
            <td class="sticky-col-3">Murid XI RPL - 04</td>
            <td class="h">H</td><td class="i">I</td><td class="s">S</td><td class="h">H</td><td class="h">H</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="empty">-</td>
            <td class="empty">-</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td>
            <td>1</td><td>1</td><td>17</td><td class="pct">26%</td>
          </tr>
          <tr>
            <td class="sticky-col">5</td>
            <td class="sticky-col-2">1050</td>
            <td class="sticky-col-3">Murid XI RPL - 05</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="empty">-</td><td class="h">H</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="empty">-</td>
            <td class="empty">-</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td>
            <td>0</td><td>1</td><td>17</td><td class="pct">30%</td>
          </tr>
          <tr>
            <td class="sticky-col">6</td>
            <td class="sticky-col-2">1051</td>
            <td class="sticky-col-3">Murid XI RPL - 06</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="empty">-</td>
            <td class="empty">-</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td>
            <td>0</td><td>0</td><td>17</td><td class="pct">35%</td>
          </tr>
          <tr>
            <td class="sticky-col">7</td>
            <td class="sticky-col-2">1052</td>
            <td class="sticky-col-3">Murid XI RPL - 07</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="empty">-</td>
            <td class="empty">-</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td>
            <td>0</td><td>0</td><td>17</td><td class="pct">35%</td>
          </tr>
          <tr>
            <td class="sticky-col">8</td>
            <td class="sticky-col-2">1053</td>
            <td class="sticky-col-3">Murid XI RPL - 08</td>
            <td class="h">H</td><td class="h">H</td><td class="i">I</td><td class="h">H</td><td class="h">H</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="empty">-</td>
            <td class="empty">-</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td>
            <td>0</td><td>1</td><td>17</td><td class="pct">30%</td>
          </tr>
          <tr>
            <td class="sticky-col">9</td>
            <td class="sticky-col-2">1054</td>
            <td class="sticky-col-3">Murid XI RPL - 09</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="empty">-</td>
            <td class="empty">-</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td>
            <td>0</td><td>0</td><td>17</td><td class="pct">35%</td>
          </tr>
          <tr>
            <td class="sticky-col">10</td>
            <td class="sticky-col-2">1055</td>
            <td class="sticky-col-3">Murid XI RPL - 10</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="h">H</td>
            <td class="h">H</td><td class="h">H</td><td class="h">H</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td>
            <td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="empty">-</td>
            <td class="empty">-</td><td class="a">A</td><td class="a">A</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td><td class="empty">-</td><td class="empty">-</td><td class="a">A</td><td class="a">A</td>
            <td class="a">A</td>
            <td>0</td><td>0</td><td>18</td><td class="pct">30%</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<style>
  /* Reset card borders for cleaner look */
  .card { 
    border: 1px solid var(--border);
    background: var(--surface);
    border-radius: 16px;
    padding: 24px;
  }
  
  /* Filter card */
  .filter-card {
    margin: 20px 0;
  }
  
  .filter-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 24px;
  }
  
  .filter-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
  
  .filter-label {
    font-size: 0.875rem;
    font-weight: 500;
    color: #334155;
  }
  
  .filter-select {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    background: white;
    font-size: 0.9375rem;
    color: #64748B;
    cursor: pointer;
    transition: all 0.15s ease;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg width='12' height='8' viewBox='0 0 12 8' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1 1.5L6 6.5L11 1.5' stroke='%2364748B' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    padding-right: 40px;
  }
  
  .filter-select:hover {
    border-color: #CBD5E1;
  }
  
  .filter-select:focus {
    outline: none;
    border-color: #10B981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
  }
  
  /* Status section */
  .status-section {
    padding-top: 20px;
    border-top: 1px solid #F1F5F9;
  }
  
  .status-label {
    font-size: 0.875rem;
    font-weight: 500;
    color: #334155;
    margin-bottom: 12px;
  }
  
  .status-badges {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
  }
  
  .status-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 0.875rem;
    font-weight: 500;
    border: 1px solid;
  }
  
  .status-badge .badge-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    border-radius: 4px;
    font-weight: 600;
    font-size: 0.75rem;
  }
  
  .status-badge.hadir {
    background: #ECFDF5;
    border-color: #A7F3D0;
    color: #065F46;
  }
  
  .status-badge.hadir .badge-icon {
    background: #10B981;
    color: white;
  }
  
  .status-badge.izin {
    background: #FEF3C7;
    border-color: #FCD34D;
    color: #92400E;
  }
  
  .status-badge.izin .badge-icon {
    background: #F59E0B;
    color: white;
  }
  
  .status-badge.sakit {
    background: #DBEAFE;
    border-color: #93C5FD;
    color: #1E40AF;
  }
  
  .status-badge.sakit .badge-icon {
    background: #3B82F6;
    color: white;
  }
  
  .status-badge.alfa {
    background: #FEE2E2;
    border-color: #FCA5A5;
    color: #991B1B;
  }
  
  .status-badge.alfa .badge-icon {
    background: #EF4444;
    color: white;
  }
  
  /* Summary Cards */
  .summary-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-top: 24px;
    margin-bottom: 16px;
  }
  
  .summary-card {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 16px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
  }
  
  .summary-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  
  .summary-icon.user {
    background: #F1F5F9;
    color: #64748B;
  }
  
  .summary-icon.check {
    background: #ECFDF5;
    color: #10B981;
  }
  
  .summary-icon.alert {
    background: #FEF3C7;
    color: #F59E0B;
  }
  
  .summary-icon.close {
    background: #FEE2E2;
    color: #EF4444;
  }
  
  .summary-content {
    flex: 1;
    min-width: 0;
  }
  
  .summary-label {
    font-size: 0.8125rem;
    color: #64748B;
    margin-bottom: 4px;
    line-height: 1.3;
  }
  
  .summary-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1E293B;
    line-height: 1;
  }
  
  /* Notice Bar */
  .notice-bar {
    text-align: center;
    padding: 12px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    color: #64748B;
    font-size: 0.8125rem;
    margin-bottom: 16px;
  }
  
  /* Table Wrapper */
  .table-wrapper {
    overflow-x: auto;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    background: white;
  }
  
  /* Attendance Table */
  .attendance-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.8125rem;
    min-width: 1400px;
  }
  
  .attendance-table thead {
    background: #F8FAFC;
  }
  
  .attendance-table th {
    padding: 10px 8px;
    text-align: center;
    font-weight: 600;
    color: #64748B;
    border-bottom: 1px solid #E2E8F0;
    white-space: nowrap;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.02em;
  }
  
  .attendance-table td {
    padding: 12px 8px;
    text-align: center;
    border-bottom: 1px solid #F1F5F9;
    font-size: 0.8125rem;
  }
  
  .attendance-table tbody tr:hover {
    background: #F8FAFC;
  }
  
  /* Sticky columns */
  .sticky-col, .sticky-col-2, .sticky-col-3 {
    position: sticky;
    background: white;
    z-index: 2;
    border-right: 1px solid #E2E8F0;
  }
  
  .attendance-table tbody tr:hover .sticky-col,
  .attendance-table tbody tr:hover .sticky-col-2,
  .attendance-table tbody tr:hover .sticky-col-3 {
    background: #F8FAFC;
  }
  
  .sticky-col {
    left: 0;
    width: 50px;
    font-weight: 600;
    color: #64748B;
  }
  
  .sticky-col-2 {
    left: 50px;
    width: 70px;
    font-weight: 600;
    color: #475569;
  }
  
  .sticky-col-3 {
    left: 120px;
    width: 180px;
    text-align: left;
    font-weight: 500;
    color: #1E293B;
  }
  
  .attendance-table thead th.sticky-col,
  .attendance-table thead th.sticky-col-2,
  .attendance-table thead th.sticky-col-3 {
    background: #F8FAFC;
    z-index: 3;
  }
  
  /* Status cells */
  .attendance-table td.h {
    color: #10B981;
    font-weight: 600;
  }
  
  .attendance-table td.s {
    color: #3B82F6;
    font-weight: 600;
  }
  
  .attendance-table td.i {
    color: #F59E0B;
    font-weight: 600;
  }
  
  .attendance-table td.a {
    color: #EF4444;
    font-weight: 600;
  }
  
  .attendance-table td.empty {
    color: #CBD5E1;
  }
  
  .attendance-table td.pct {
    font-weight: 600;
    color: #1E293B;
  }
  
  /* Actions in page title area */
  .page-title .actions {
    display: flex;
    gap: 12px;
    align-items: center;
    margin-top: 0;
  }
  
  /* Export button styles matching the design */
  .btn-export {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 14px 28px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.2s ease;
    border: none;
    outline: none;
  }
  
  .btn-export.pdf {
    background: #10B981;
    color: white;
    box-shadow: 0 2px 8px rgba(16, 185, 129, 0.25);
  }
  
  .btn-export.pdf:hover {
    background: #059669;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
    transform: translateY(-1px);
  }
  
  .btn-export.pdf:active {
    transform: translateY(0);
    box-shadow: 0 2px 6px rgba(16, 185, 129, 0.25);
  }
  
  .btn-export.print {
    background: white;
    color: #64748B;
    border: 1px solid #E2E8F0;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
  }
  
  .btn-export.print:hover {
    background: #F8FAFC;
    border-color: #CBD5E1;
    color: #475569;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
    transform: translateY(-1px);
  }
  
  .btn-export.print:active {
    transform: translateY(0);
    background: #F1F5F9;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
  }
  
  .btn-export svg {
    width: 20px;
    height: 20px;
  }
  
  /* Responsive */
  @media (max-width: 1024px) {
    .summary-cards {
      grid-template-columns: repeat(2, 1fr);
    }
  }
  
  @media (max-width: 768px) {
    .filter-grid {
      grid-template-columns: 1fr;
    }
    
    .summary-cards {
      grid-template-columns: 1fr;
    }
    
    .page-title .actions {
      flex-direction: row;
      gap: 8px;
    }
    
    .btn-export {
      font-size: 0.875rem;
      padding: 12px 20px;
    }
    
    .btn-export svg {
      width: 18px;
      height: 18px;
    }
  }
  
  @media (max-width: 640px) {
    .page-title .actions {
      flex-direction: column;
      width: 100%;
      align-items: stretch;
    }
    
    .btn-export {
      width: 100%;
      justify-content: center;
    }
    
    .status-badges {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
    }
  }
  
  /* Remove any decorative elements */
  body::before, body::after { display: none; }
  .section-title::after { display: none !important; }
</style>

<script>
function handleKelasChange() {
  const select = document.getElementById('kelasSelect');
  const table = document.getElementById('rekapTable');
  
  if (select.value) {
    table.style.display = 'block';
  } else {
    table.style.display = 'none';
  }
}
</script>

<?php
$content = ob_get_clean();
render_page('Rekap Agenda','Agenda',$content);
?>