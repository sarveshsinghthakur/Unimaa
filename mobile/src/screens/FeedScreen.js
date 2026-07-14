import React from 'react';
import { View, FlatList, StyleSheet, Text, ActivityIndicator } from 'react-native';
import PostCard from '../components/PostCard';
import SearchBar from '../components/SearchBar';
import { LoadingState } from '../components/SkeletonLoader';
import EmptyState from '../components/EmptyState';
import { useFeed } from '../hooks/useFeed';

const FeedScreen = () => {
  const {
    posts,
    loading,
    refreshing,
    loadingMore,
    isSearching,
    handleRefresh,
    handleLoadMore,
    handleSearch
  } = useFeed();

  const renderFooter = () => {
    if (!loadingMore) return null;
    return (
      <View style={styles.footerLoader}>
        <ActivityIndicator color="#6C63FF" />
      </View>
    );
  };

  return (
    <View style={styles.container}>
      <View style={styles.header}>
        <Text style={styles.title}>Real Connections</Text>
      </View>
      
      <SearchBar onSearch={handleSearch} />

      {loading && !refreshing ? (
        <LoadingState />
      ) : (
        <FlatList
          data={posts}
          keyExtractor={(item) => item.id.toString()}
          renderItem={({ item }) => <PostCard post={item} />}
          contentContainerStyle={styles.listContainer}
          refreshing={refreshing}
          onRefresh={handleRefresh}
          onEndReached={handleLoadMore}
          onEndReachedThreshold={0.5}
          ListFooterComponent={renderFooter}
          ListEmptyComponent={<EmptyState isSearch={isSearching} />}
        />
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#0A0A0A',
  },
  header: {
    paddingHorizontal: 16,
    paddingTop: 16,
    paddingBottom: 8,
    backgroundColor: '#0A0A0A',
  },
  title: {
    fontSize: 28,
    fontWeight: 'bold',
    color: '#FFFFFF',
    letterSpacing: -0.5,
  },
  listContainer: {
    paddingVertical: 16,
    flexGrow: 1,
  },
  footerLoader: {
    paddingVertical: 20,
    alignItems: 'center',
  }
});

export default FeedScreen;
