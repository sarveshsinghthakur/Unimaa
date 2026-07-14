import { useState, useEffect, useCallback } from 'react';
import { getFeed, searchPosts } from '../services/api';

export const useFeed = () => {
  const [posts, setPosts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [loadingMore, setLoadingMore] = useState(false);
  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(true);
  const [isSearching, setIsSearching] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');

  const fetchPosts = async (pageNum = 1, shouldRefresh = false) => {
    try {
      if (shouldRefresh) {
        setRefreshing(true);
      } else if (pageNum > 1) {
        setLoadingMore(true);
      } else {
        setLoading(true);
      }

      const response = await getFeed(pageNum);
      const newPosts = response.data;

      if (newPosts.length === 0 || newPosts.length < 10) {
        setHasMore(false);
      } else {
        setHasMore(true);
      }

      if (pageNum === 1) {
        setPosts(newPosts);
      } else {
        setPosts(prev => [...prev, ...newPosts]);
      }
      
      setPage(pageNum);
    } catch (error) {
      console.error("Error fetching feed:", error);
    } finally {
      setLoading(false);
      setRefreshing(false);
      setLoadingMore(false);
    }
  };

  const executeSearch = async (query) => {
    try {
      setLoading(true);
      const response = await searchPosts(query);
      setPosts(response.data);
      setHasMore(false); // Search results usually don't paginate the same way
    } catch (error) {
      console.error("Error searching:", error);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    if (searchQuery.trim().length > 0) {
      setIsSearching(true);
      executeSearch(searchQuery);
    } else {
      setIsSearching(false);
      fetchPosts(1);
    }
  }, [searchQuery]);

  const handleRefresh = () => {
    if (!isSearching) {
      fetchPosts(1, true);
    }
  };

  const handleLoadMore = () => {
    if (!isSearching && hasMore && !loadingMore && !loading) {
      fetchPosts(page + 1);
    }
  };

  const handleSearch = useCallback((query) => {
    setSearchQuery(query);
  }, []);

  return {
    posts,
    loading,
    refreshing,
    loadingMore,
    isSearching,
    handleRefresh,
    handleLoadMore,
    handleSearch
  };
};
