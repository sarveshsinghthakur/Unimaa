import React from 'react';
import { View, StyleSheet, FlatList, ActivityIndicator } from 'react-native';

export const SkeletonLoader = () => {
  return (
    <View style={styles.card}>
      <View style={styles.header}>
        <View style={styles.avatar} />
        <View style={styles.headerText}>
          <View style={styles.nameLine} />
          <View style={styles.timeLine} />
        </View>
      </View>
      <View style={styles.contentLine1} />
      <View style={styles.contentLine2} />
      <View style={styles.contentLine3} />
    </View>
  );
};

export const LoadingState = () => {
  return (
    <FlatList
      data={[1, 2, 3]}
      keyExtractor={item => item.toString()}
      renderItem={() => <SkeletonLoader />}
      contentContainerStyle={{ paddingVertical: 16 }}
    />
  );
};

const styles = StyleSheet.create({
  card: {
    backgroundColor: '#1A1A2E',
    borderRadius: 16,
    padding: 16,
    marginHorizontal: 16,
    marginBottom: 16,
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 12,
  },
  avatar: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: '#2A2A4A',
    marginRight: 12,
  },
  headerText: {
    flex: 1,
  },
  nameLine: {
    width: 120,
    height: 16,
    backgroundColor: '#2A2A4A',
    borderRadius: 4,
    marginBottom: 6,
  },
  timeLine: {
    width: 60,
    height: 12,
    backgroundColor: '#2A2A4A',
    borderRadius: 4,
  },
  contentLine1: {
    width: '100%',
    height: 14,
    backgroundColor: '#2A2A4A',
    borderRadius: 4,
    marginBottom: 8,
  },
  contentLine2: {
    width: '90%',
    height: 14,
    backgroundColor: '#2A2A4A',
    borderRadius: 4,
    marginBottom: 8,
  },
  contentLine3: {
    width: '60%',
    height: 14,
    backgroundColor: '#2A2A4A',
    borderRadius: 4,
  }
});
