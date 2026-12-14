import React, { useState, useEffect, useMemo, useCallback } from 'react';
import Navbar from './components/Navbar.jsx';
import HeroFilters from './components/HeroFilters.jsx';
import FeaturedPropsGrid from './components/FeaturedPropsGrid.jsx';
import PropsTableList from './components/PropsTableList.jsx';
import StatsDrawer from './components/StatsDrawer.jsx';
import TacticalHeatmapModal from './components/TacticalHeatmapModal.jsx';
import AuthModal from './components/AuthModal.jsx';
import BetTrackerView from './components/BetTrackerView.jsx';
import AddBetModal from './components/AddBetModal.jsx';
import AdminPanelView from './components/admin/AdminPanelView.jsx';
import Button from './components/common/Button.jsx';
import { getProps } from './services/propsService.js';
import { checkSession, logoutUser } from './services/authService.js';
import { getBets, createBet, updateBet, deleteBet } from './services/trackerService.js';
import { refreshAdminOdds } from './services/adminService.js';
import { formatBetType } from './utils/formatters.js';
import { Loader2, AlertTriangle, RefreshCw, Lock, LogIn, UserPlus } from 'lucide-react';

export default function App() {
  const [selectedSport, setSelectedSport] = useState('all');
  const [searchQuery, setSearchQuery] = useState('');
  const [propsData, setPropsData] = useState([]);
  const [allPropsList, setAllPropsList] = useState([]);
  const [allPropsCount, setAllPropsCount] = useState(null);
  const [propsError, setPropsError] = useState('');
  const [loading, setLoading] = useState(true);
  const [selectedProp, setSelectedProp] = useState(null);
  const [isDrawerOpen, setIsDrawerOpen] = useState(false);
  const [isHeatmapOpen, setIsHeatmapOpen] = useState(false);
  const [heatmapPlayerId, setHeatmapPlayerId] = useState(null);
  const [activeTab, setActiveTab] = useState('dashboard'); // 'dashboard' | 'catalog' | 'tracker' | 'admin'

  // Admin sync states
  const [isRefreshingOdds, setIsRefreshingOdds] = useState(false);
  const [refreshSuccessMsg, setRefreshSuccessMsg] = useState('');
  const [refreshErrorMsg, setRefreshErrorMsg] = useState('');

  // Authentication State
  const [currentUser, setCurrentUser] = useState(null);
  const [authModalOpen, setAuthModalOpen] = useState(false);
  const [authModalMode, setAuthModalMode] = useState('login');

  // Bet Tracker State (Sprint 3)
  const [bets, setBets] = useState([]);
  const [trackerMetrics, setTrackerMetrics] = useState(null);
  const [trackerError, setTrackerError] = useState('');
  const [addBetModalOpen, setAddBetModalOpen] = useState(false);
  const [betModalProp, setBetModalProp] = useState(null);

  const isAdmin = currentUser?.role_name === 'admin' || currentUser?.role === 'admin';

  // Verify initial user session
  useEffect(() => {
    async function verifyUser() {
      const res = await checkSession();
      if (res.isAuthenticated) {
        setCurrentUser(res.user);
      } else {
        setCurrentUser(null);
      }
    }
    verifyUser();
  }, []);

  // Load Bet Tracker bets strictly when an authenticated user exists
  const loadBets = useCallback(async () => {
    if (!currentUser) {
      setBets([]);
      setTrackerMetrics(null);
      setTrackerError('');
      return;
    }

    const res = await getBets();
    if (res.success) {
      setBets(res.bets);
      setTrackerMetrics(res.metrics);
      setTrackerError('');
    } else {
      setBets([]);
      setTrackerMetrics(null);
      setTrackerError(res.message || 'No se pudo cargar tu Bet Tracker.');
    }
  }, [currentUser]);

  useEffect(() => {
    loadBets();
  }, [loadBets]);

  // Load props from asynchronous service (Fetch API)
  const loadData = useCallback(async () => {
    setLoading(true);
    setPropsError('');
    try {
      const res = await getProps(selectedSport);
      if (res.success) {
        setPropsData(res.props);
        if (selectedSport === 'all') {
          setAllPropsList(res.props);
          setAllPropsCount(res.props.length);
        }
      } else {
        setPropsData([]);
        setPropsError(res.error || 'No se pudieron cargar las proposiciones.');
      }
    } catch {
      setPropsData([]);
      setPropsError('Error inesperado al consultar las proposiciones.');
    } finally {
      setLoading(false);
    }
  }, [selectedSport]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  // Admin Odds Refresh Action
  const handleRefreshOdds = async () => {
    if (!isAdmin) return;
    setIsRefreshingOdds(true);
    setRefreshSuccessMsg('');
    setRefreshErrorMsg('');
    const res = await refreshAdminOdds('americanfootball_nfl');
    setIsRefreshingOdds(false);
    if (res.success) {
      setRefreshSuccessMsg(res.message);
      await loadData();
      setTimeout(() => setRefreshSuccessMsg(''), 4000);
    } else {
      setRefreshErrorMsg(res.message || 'Error al sincronizar cuotas.');
      setTimeout(() => setRefreshErrorMsg(''), 5000);
    }
  };

  // Client-side real-time filter by search query
  const filteredProps = useMemo(() => {
    if (!searchQuery.trim()) return propsData;
    const q = searchQuery.toLowerCase().trim();
    return propsData.filter((p) => {
      const betLabel = formatBetType(p.bet_type).toLowerCase();
      return (
        (p.player_name || '').toLowerCase().includes(q) ||
        (p.team_name || '').toLowerCase().includes(q) ||
        (p.team_abbreviation || '').toLowerCase().includes(q) ||
        betLabel.includes(q) ||
        (p.player_position || '').toLowerCase().includes(q)
      );
    });
  }, [propsData, searchQuery]);

  // NFL athletes that appear in the loaded props, for the tactical modal's player selector
  const tacticalPlayers = useMemo(() => {
    const sourceList = allPropsList.length > 0 ? allPropsList : propsData;
    const byId = new Map();
    for (const p of sourceList) {
      if (p.sport_slug === 'nfl' && !byId.has(p.player_id)) {
        byId.set(p.player_id, {
          player_id: p.player_id,
          name: p.player_name,
          position: p.player_position,
          team: p.team_abbreviation,
        });
      }
    }
    return [...byId.values()];
  }, [allPropsList, propsData]);

  const handleOpenStats = (prop) => {
    setSelectedProp(prop);
    setIsDrawerOpen(true);
  };

  const handleCloseStats = () => {
    setIsDrawerOpen(false);
  };

  const handleOpenHeatmap = (playerId) => {
    setHeatmapPlayerId(playerId);
    setIsHeatmapOpen(true);
  };

  const handleLogout = async () => {
    await logoutUser();
    setCurrentUser(null);
    setBets([]);
    setTrackerMetrics(null);
    setTrackerError('');
    if (activeTab === 'admin') {
      setActiveTab('dashboard');
    }
  };

  // Bet Tracker Handlers (Sprint 3)
  const handleOpenAddBetModal = (prop = null) => {
    if (!currentUser) {
      setAuthModalMode('login');
      setAuthModalOpen(true);
      return;
    }
    setBetModalProp(prop);
    setAddBetModalOpen(true);
  };

  const handleBetAdded = async (betData) => {
    setTrackerError('');
    const res = await createBet(betData);
    if (res.success) {
      await loadBets();
    } else {
      setTrackerError(res.message || 'No se pudo registrar la apuesta.');
    }
    return res;
  };

  const handleUpdateBetStatus = async (betId, newStatus) => {
    setTrackerError('');
    const currentBet = bets.find((b) => b.bet_id === betId);
    const res = await updateBet(betId, {
      status: newStatus,
      notes: currentBet?.notes ?? '',
    });
    if (res.success) {
      await loadBets();
    } else {
      setTrackerError(res.message || 'No se pudo actualizar el estado de la apuesta.');
    }
    return res;
  };

  const handleUpdateBetNotes = async (betId, newNotes) => {
    setTrackerError('');
    const currentBet = bets.find((b) => b.bet_id === betId);
    const res = await updateBet(betId, {
      status: currentBet?.status || 'pending',
      notes: newNotes,
    });
    if (res.success) {
      await loadBets();
    } else {
      setTrackerError(res.message || 'No se pudieron actualizar las notas de la apuesta.');
    }
    return res;
  };

  const handleDeleteBet = async (betId) => {
    setTrackerError('');
    const res = await deleteBet(betId);
    if (res.success) {
      await loadBets();
    } else {
      setTrackerError(res.message || 'No se pudo eliminar la apuesta.');
    }
    return res;
  };

  const fixedAllCount = allPropsCount !== null ? allPropsCount : propsData.length;

  return (
    <div className="min-h-screen bg-[#050811] text-slate-100 flex flex-col justify-between selection:bg-brand-cyan/20 selection:text-brand-cyan">

      {/* Top Navigation */}
      <div>
        <Navbar
          activeTab={activeTab}
          onSelectTab={setActiveTab}
          currentUser={currentUser}
          onOpenLogin={() => { setAuthModalMode('login'); setAuthModalOpen(true); }}
          onOpenRegister={() => { setAuthModalMode('register'); setAuthModalOpen(true); }}
          onLogout={handleLogout}
          trackerBetsCount={bets.filter((b) => b.status === 'pending').length}
        />

        {/* View Switcher: Admin Panel vs Bet Tracker vs Main Dashboard */}
        {activeTab === 'admin' ? (
          <main>
            <AdminPanelView currentUser={currentUser} isAdmin={isAdmin} />
          </main>
        ) : activeTab === 'tracker' ? (
          <main>
            {!currentUser ? (
              <section className="mx-auto max-w-2xl px-4 py-16 sm:px-6 lg:px-8">
                <div className="rounded-2xl border border-slate-800 bg-[#0D1527] p-8 sm:p-10 text-center shadow-xl">
                  <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-brand-cyan/30 bg-brand-cyan/15 text-brand-cyan">
                    <Lock className="h-7 w-7" />
                  </div>
                  <h2 className="font-display text-2xl font-extrabold text-white">
                    Inicia sesión para acceder a tu Bet Tracker
                  </h2>
                  <p className="mt-2 text-sm text-slate-400">
                    Guarda tus picks, edita notas personales y calcula automáticamente tu ROI y tasa de acierto en tu cuenta segura.
                  </p>
                  <div className="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <Button
                      variant="primary"
                      size="md"
                      icon={LogIn}
                      onClick={() => { setAuthModalMode('login'); setAuthModalOpen(true); }}
                    >
                      <span>Iniciar Sesión</span>
                    </Button>
                    <Button
                      variant="secondary"
                      size="md"
                      icon={UserPlus}
                      onClick={() => { setAuthModalMode('register'); setAuthModalOpen(true); }}
                    >
                      <span>Crear Cuenta</span>
                    </Button>
                  </div>
                </div>
              </section>
            ) : (
              <BetTrackerView
                bets={bets}
                backendMetrics={trackerMetrics}
                errorMessage={trackerError}
                onDismissError={() => setTrackerError('')}
                onUpdateStatus={handleUpdateBetStatus}
                onUpdateNotes={handleUpdateBetNotes}
                onDeleteBet={handleDeleteBet}
                onOpenAddModal={handleOpenAddBetModal}
              />
            )}
          </main>
        ) : (
          <>
            {/* Hero & Real-time Filter Bar with Admin-Only Live Sync Button */}
            <HeroFilters
              selectedSport={selectedSport}
              onSelectSport={setSelectedSport}
              searchQuery={searchQuery}
              onSearchChange={setSearchQuery}
              totalPropsCount={fixedAllCount}
              featuredCount={filteredProps.filter((p) => p.is_featured).length}
              isAdmin={isAdmin}
              isRefreshingOdds={isRefreshingOdds}
              onRefreshOdds={handleRefreshOdds}
              refreshSuccessMsg={refreshSuccessMsg}
              refreshErrorMsg={refreshErrorMsg}
            />

            {/* Loading / Error / Content States */}
            {loading ? (
              <div className="flex flex-col items-center justify-center py-20 text-slate-400">
                <Loader2 className="h-8 w-8 animate-spin text-brand-cyan mb-2" />
                <p className="text-xs font-mono">Consultando cuotas en vivo...</p>
              </div>
            ) : propsError ? (
              <section className="mx-auto max-w-2xl px-4 py-16 sm:px-6 lg:px-8">
                <div className="rounded-2xl border border-red-500/30 bg-[#0D1527] p-8 text-center shadow-xl">
                  <AlertTriangle className="mx-auto h-10 w-10 text-red-400 mb-3" />
                  <h2 className="font-display text-xl font-bold text-white">
                    No se pudieron cargar las proposiciones
                  </h2>
                  <p className="mt-2 text-xs sm:text-sm text-slate-400">
                    {propsError}
                  </p>
                  <div className="mt-6">
                    <Button variant="primary" size="md" icon={RefreshCw} onClick={loadData}>
                      <span>Reintentar</span>
                    </Button>
                  </div>
                </div>
              </section>
            ) : (
              <main>
                {/* Level 1: Featured Picks Grid (Only on Dashboard tab or when searching) */}
                {(activeTab === 'dashboard' || searchQuery) && (
                  <FeaturedPropsGrid
                    props={filteredProps}
                    onOpenStats={handleOpenStats}
                    onOpenHeatmap={handleOpenHeatmap}
                  />
                )}

                {/* Level 2: Full Propositions Catalog with USA Sportsbooks */}
                <PropsTableList
                  props={filteredProps}
                  onOpenStats={handleOpenStats}
                  searchQuery={searchQuery}
                  selectedSport={selectedSport}
                  onRetry={loadData}
                />
              </main>
            )}
          </>
        )}
      </div>

      {/* Slide-over Stats & Odds Drawer */}
      <StatsDrawer
        prop={selectedProp}
        isOpen={isDrawerOpen}
        onClose={handleCloseStats}
        onOpenHeatmap={handleOpenHeatmap}
        onAddBet={(prop) => {
          handleCloseStats();
          handleOpenAddBetModal(prop);
        }}
      />

      {/* Tactical NFL Field Heatmap Modal directly bound to player */}
      <TacticalHeatmapModal
        isOpen={isHeatmapOpen}
        selectedPlayerId={heatmapPlayerId}
        players={tacticalPlayers}
        onClose={() => setIsHeatmapOpen(false)}
      />

      {/* Add / Register Bet Modal (Sprint 3) */}
      <AddBetModal
        isOpen={addBetModalOpen}
        onClose={() => setAddBetModalOpen(false)}
        prop={betModalProp}
        propsData={allPropsList.length > 0 ? allPropsList : propsData}
        onBetAdded={handleBetAdded}
      />

      {/* Authentication Modal */}
      <AuthModal
        isOpen={authModalOpen}
        initialMode={authModalMode}
        onClose={() => setAuthModalOpen(false)}
        onAuthSuccess={(user) => setCurrentUser(user)}
      />

      {/* Institutional Formal Footer */}
      <footer className="mt-16 border-t border-slate-800/80 bg-[#070B16] py-8 text-center text-xs text-slate-400">
        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
          <div className="flex items-center gap-2">
            <img src="/logo_matchupiq_app.png" alt="MatchupIQ" className="h-6 w-auto opacity-75" />
            <span className="font-display font-bold text-white tracking-wide">MatchupIQ</span>
          </div>

          <div className="text-[11px] font-mono text-slate-400">
            MatchupIQ © 2026 — ISC 5-A (UAA)
          </div>

          <div className="text-[11px] text-slate-400">
            Programación de Sistemas Web
          </div>
        </div>
      </footer>

    </div>
  );
}
